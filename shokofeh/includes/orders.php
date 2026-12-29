<?php
declare(strict_types=1);

/* =====================================================================
   سفارش‌ها: ثبت (تراکنش SQL)، گردش وضعیت و موجودی انبار
   ===================================================================== */

// نوع خطا برای مشکلاتی که مشتری باید ببیند
class OrderException extends RuntimeException {}

/** روند وضعیت‌ها. وضعیت سفارش از وضعیت کالاهای فروشنده‌ها به دست می‌آید. */
// ترتیب وضعیت‌ها از اول تا آخر
function status_rank(): array
{
    return ['pending_payment' => 0, 'paid' => 1, 'processing' => 2, 'ready_to_ship' => 3, 'shipped' => 4, 'delivered' => 5];
}

/** فروشنده از وضعیت فعلی به کدام وضعیت‌ها می‌تواند (بخش خودش از) سفارش را ببرد. */
// تغییر وضعیت‌های مجاز از هر وضعیت
function allowed_next_statuses(string $current): array
{
    return [
        'pending_payment' => ['processing', 'cancelled'],
        'paid'            => ['processing', 'cancelled'],
        'processing'      => ['ready_to_ship', 'cancelled'],
        'ready_to_ship'   => ['shipped'],
        'shipped'         => ['delivered'],
        'delivered'       => [],
        'cancelled'       => [],
    ][$current] ?? [];
}

// وضعیت سفارش برابر عقب‌ترین قلمی است که لغو نشده
function derive_order_status(array $itemStatuses): string
{
    $active = array_values(array_filter($itemStatuses, fn($s) => $s !== 'cancelled'));
    if (!$active) {
        return 'cancelled';
    }
    $rank = status_rank();
    $min = 'delivered';
    foreach ($active as $s) {
        if (($rank[$s] ?? 0) < ($rank[$min] ?? 5)) {
            $min = $s;
        }
    }
    return $min;
}

/**
 * ساخت سفارش از سبد فعلی. همه‌چیز (قیمت، تخفیف، مالیات، موجودی) در سرور و داخل یک تراکنش
 * حساب می‌شود و ردیف‌های موجودی قفل می‌شوند تا بیش از موجودی فروخته نشود.
 * 
 * @param array $ship   کلیدها: full_name, phone, country, city, address, postal_code, address_id (اختیاری)
 * @param string $method 'test' | 'cod'
 * @return array{order_id:int,order_number:string,status:string}
 */
// تبدیل سبد خرید به سفارش
function place_order(int $userId, array $ship, string $method, ?string $couponCode): array
{
    // روش پرداخت باید وجود داشته باشد
    $gateway = payment_gateways()[$method] ?? null;
    if (!$gateway) {
        throw new OrderException('Please choose a valid payment method.');
    }

    // همه‌ی مراحل زیر با هم موفق می‌شوند یا هیچ‌کدام انجام نمی‌شود
    $result = db_transaction(function () use ($userId, $ship, $method, $couponCode, $gateway) {
        // سبد نباید خالی باشد
        $raw = cart_raw();
        if (!$raw) {
            throw new OrderException('Your cart is empty.');
        }
        $ids = array_keys($raw);
        $in  = placeholders(count($ids));

        // ۱) قفل ردیف کتاب‌ها تا خریداران هم‌زمان بیش از موجودی نخرند
        // ۱) قفل کردن ردیف کتاب‌ها تا بیش از موجودی فروخته نشود
        db_all("SELECT ProductId FROM Products WHERE ProductId IN ($in) FOR UPDATE", $ids);

        // ۲) خواندن قیمت، موجودی و فروشنده‌ی معتبر (همان تراکنش، پس ردیف‌ها قفل‌اند)
        // ۲) خواندن قیمت و موجودی واقعی از دیتابیس
        $rows = db_all("SELECT * FROM vw_ProductCatalog WHERE ProductId IN ($in)", $ids);
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int) $r['ProductId']] = catalog_normalize($r);
        }

        $lines = [];
        $subtotal = 0;
        // اعتبارسنجی هر ردیف و جمع زدن مبلغ
        foreach ($raw as $pid => $qty) {
            $p = $byId[$pid] ?? null;
            if (!$p || $p['IsDeleted'] || !(int) $p['IsPublished']) {
                throw new OrderException('A book in your cart is no longer available. Please review your cart.');
            }
            if ($qty < 1 || $qty > (int) setting('max_qty_per_item')) {
                throw new OrderException('Invalid quantity for "' . $p['Title'] . '".');
            }
            if ($p['Stock'] < $qty) {
                throw new OrderException('Sorry, only ' . $p['Stock'] . ' copy/copies of "' . $p['Title'] . '" are in stock.');
            }
            $unit = cents($p['EffectivePrice']);
            $lines[] = ['p' => $p, 'qty' => $qty, 'unit' => $unit, 'line' => $unit * $qty];
            $subtotal += $unit * $qty;
        }

        // ۳) کد تخفیف (هنگام شمردن استفاده قفل است)
        // ۳) اعمال کد تخفیف و شمردن استفاده‌ی آن
        $discount = 0;
        $couponId = null;
        $codeUsed = null;
        if ($couponCode) {
            [$c, $err] = coupon_check($couponCode, $subtotal, true);
            if (!$c) {
                throw new OrderException($err ?? 'Invalid coupon.');
            }
            $discount = coupon_discount_cents($c, $subtotal);
            $couponId = (int) $c['CouponId'];
            $codeUsed = $c['Code'];
            db_exec('UPDATE Coupons SET UsedCount = UsedCount + 1 WHERE CouponId = ?', [$couponId]);
        }

        // محاسبه‌ی ارسال، مالیات و مبلغ کل در سرور
        $shipping = cents(setting('shipping_cost'));
        $taxable  = $subtotal - $discount;
        $tax      = (int) round($taxable * (float) setting('tax_rate'));
        $total    = $taxable + $shipping + $tax;

        // دریافت وجه با روش پرداخت انتخابی
        $charge  = $gateway->charge((float) from_cents($total));
        $initial = $charge['status'] === 'paid' ? 'paid' : 'pending_payment';

        // ۴) سرتیتر سفارش (شماره‌ی یکتای موقت که بعد از گرفتن شناسه جایگزین می‌شود)
        // ۴) ذخیره‌ی سفارش و دادن شماره‌ی خوانا به آن
        $orderId = db_insert(
            'INSERT INTO Orders (OrderNumber, UserId, AddressId, ShipFullName, ShipPhone, ShipCountry, ShipCity, ShipAddress, ShipPostalCode,
                                     CouponId, CouponCode, Subtotal, DiscountAmount, ShippingCost, TaxAmount, TotalAmount, Status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                'TMP-' . bin2hex(random_bytes(10)), $userId, $ship['address_id'] ?: null,
                $ship['full_name'], $ship['phone'], $ship['country'], $ship['city'], $ship['address'], $ship['postal_code'],
                $couponId, $codeUsed, from_cents($subtotal), from_cents($discount), from_cents($shipping), from_cents($tax), from_cents($total), $initial,
            ]
        );
        $number = sprintf('SHK-%s-%04d', date('Ymd'), $orderId);
        db_exec('UPDATE Orders SET OrderNumber = ? WHERE OrderId = ?', [$number, $orderId]);

        // ۵) اقلام و کم کردن موجودی (با شرط Stock >= qty)
        // ۵) ذخیره‌ی اقلام و کم کردن موجودی
        $sellerIds = [];
        foreach ($lines as $l) {
            $p = $l['p'];
            db_exec(
                'INSERT INTO OrderItems (OrderId, ProductId, SellerId, ProductTitle, UnitPrice, Quantity, LineTotal, Status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$orderId, $p['ProductId'], $p['SellerId'], $p['Title'], from_cents($l['unit']), $l['qty'], from_cents($l['line']), $initial]
            );
            $n = db_exec('UPDATE Products SET Stock = Stock - ?, SoldCount = SoldCount + ?, UpdatedAt = NOW() WHERE ProductId = ? AND Stock >= ?',
                [$l['qty'], $l['qty'], $p['ProductId'], $l['qty']]);
            if ($n !== 1) {
                throw new OrderException('"' . $p['Title'] . '" just went out of stock. Please review your cart.');
            }
            $sellerIds[$p['SellerId']] = true;
        }

        // ۶) ثبت پرداخت
        // ۶) ثبت پرداخت (هیچ اطلاعات کارتی گرفته نمی‌شود)
        db_exec('INSERT INTO Payments (OrderId, Method, Amount, Status, TransactionRef, PaidAt) VALUES (?, ?, ?, ?, ?, ' . ($initial === 'paid' ? 'NOW()' : 'NULL') . ')',
            [$orderId, $method, from_cents($total), $charge['status'], $charge['reference']]);

        // ۷) خط زمانی و اعلان‌ها
        // ۷) تاریخچه‌ی وضعیت و اعلان برای مشتری و فروشنده‌ها
        db_exec('INSERT INTO OrderStatusHistory (OrderId, Status, Note, ChangedBy) VALUES (?, ?, ?, ?)',
            [$orderId, $initial, $method === 'test' ? 'Order placed - TEST payment accepted (simulated)' : 'Order placed - pay on delivery', $userId]);
        notify($userId, 'Order ' . $number . ' received',
            $method === 'test' ? 'Your test payment was accepted. The seller will process your order soon.' : 'Your order was placed. You will pay on delivery.',
            'customer/orders.php?id=' . $orderId);
        foreach (array_keys($sellerIds) as $sid) {
            $su = db_val('SELECT UserId FROM Sellers WHERE SellerId = ?', [$sid]);
            if ($su) {
                notify((int) $su, 'New order ' . $number, 'You have a new order to process.', 'seller/orders.php?id=' . $orderId);
            }
        }

        // ۸) خالی کردن سبد
        // ۸) خالی کردن سبد
        $cid = db_val('SELECT CartId FROM Carts WHERE UserId = ?', [$userId]);
        if ($cid) {
            db_exec('DELETE FROM CartItems WHERE CartId = ?', [(int) $cid]);
        }
        return ['order_id' => $orderId, 'order_number' => $number, 'status' => $initial];
    });

    // پاک کردن سبد و کد تخفیف از نشست
    unset($_SESSION['coupon'], $_SESSION['cart']);
    return $result;
}

/** سفارش‌هایی که حداقل یک کالای این مشتری را دارند */
// فهرست سفارش‌های یک مشتری
function customer_orders(int $userId, int $offset = 0, int $limit = 100): array
{
    $offset = max(0, $offset);
    $limit  = max(1, min(200, $limit));
    return db_all(
        "SELECT o.OrderId, o.OrderNumber, o.TotalAmount, o.Status, o.CreatedAt,
                (SELECT SUM(Quantity) FROM OrderItems WHERE OrderId = o.OrderId) AS ItemCount
         FROM Orders o WHERE o.UserId = ? ORDER BY o.CreatedAt DESC, o.OrderId DESC
         LIMIT $limit OFFSET $offset",
        [$userId]
    );
}

// یک سفارش این مشتری با اقلام، تاریخچه و پرداخت
function customer_order(int $userId, int $orderId): ?array
{
    $o = db_one('SELECT * FROM Orders WHERE OrderId = ? AND UserId = ?', [$orderId, $userId]);
    if (!$o) {
        return null;
    }
    $o['items'] = db_all(
        'SELECT oi.*, s.ShopName,
                COALESCE((SELECT ImagePath FROM ProductImages i WHERE i.ProductId = oi.ProductId ORDER BY i.IsPrimary DESC, i.SortOrder LIMIT 1), \'images/purplebook.jpg\') AS ImagePath
         FROM OrderItems oi JOIN Sellers s ON s.SellerId = oi.SellerId WHERE oi.OrderId = ? ORDER BY oi.OrderItemId',
        [$orderId]
    );
    $o['history'] = db_all('SELECT Status, Note, CreatedAt FROM OrderStatusHistory WHERE OrderId = ? ORDER BY CreatedAt, HistoryId', [$orderId]);
    $o['payment'] = db_one('SELECT Method, Status, Amount, TransactionRef, PaidAt FROM Payments WHERE OrderId = ? ORDER BY PaymentId DESC LIMIT 1', [$orderId]);
    return $o;
}

/*
 * بخش فروشنده: فروشنده فقط کالاهای خودش را می‌بیند و تغییر می‌دهد
 */

function seller_orders(int $sellerId, string $status = '', int $offset = 0, int $limit = 20): array
{
    // سفارش‌هایی که کالای این فروشنده را دارند
    $offset = max(0, $offset);
    $limit  = max(1, min(200, $limit));
    $where = 'oi.SellerId = ?';
    $params = [$sellerId];
    if ($status !== '' && isset(order_status_labels()[$status])) {
        $where .= ' AND oi.Status = ?';
        $params[] = $status;
    }
    return db_all(
        "SELECT o.OrderId, o.OrderNumber, o.CreatedAt, o.ShipFullName, oi.Status,
                SUM(oi.Quantity) AS Items, SUM(oi.LineTotal) AS Amount
         FROM OrderItems oi JOIN Orders o ON o.OrderId = oi.OrderId
         WHERE $where
         GROUP BY o.OrderId, o.OrderNumber, o.CreatedAt, o.ShipFullName, oi.Status
         ORDER BY o.CreatedAt DESC, o.OrderId DESC
         LIMIT $limit OFFSET $offset",
        $params
    );
}

// شمردن آن‌ها برای صفحه‌بندی
function seller_orders_count(int $sellerId, string $status = ''): int
{
    $where = 'SellerId = ?';
    $params = [$sellerId];
    if ($status !== '' && isset(order_status_labels()[$status])) {
        $where .= ' AND Status = ?';
        $params[] = $status;
    }
    return (int) db_val("SELECT COUNT(*) FROM (SELECT DISTINCT OrderId, Status FROM OrderItems WHERE $where) x", $params);
}

// یک سفارش، فقط با اقلام همین فروشنده
function seller_order(int $sellerId, int $orderId): ?array
{
    $items = db_all(
        'SELECT oi.* FROM OrderItems oi WHERE oi.OrderId = ? AND oi.SellerId = ? ORDER BY oi.OrderItemId',
        [$orderId, $sellerId]
    );
    if (!$items) {
        return null;                       // سفارش این فروشنده نیست، پس مثل «پیدا نشد» رفتار می‌شود
    }
    $o = db_one('SELECT OrderId, OrderNumber, ShipFullName, ShipPhone, ShipCountry, ShipCity, ShipAddress, ShipPostalCode, Status AS OrderStatus, CreatedAt
                 FROM Orders WHERE OrderId = ?', [$orderId]);
    $o['items'] = $items;
    $o['Status'] = $items[0]['Status'];
    $o['TrackingCode'] = $items[0]['TrackingCode'];
    $o['Amount'] = array_sum(array_map(fn($i) => (float) $i['LineTotal'], $items));
    $o['history'] = db_all('SELECT Status, Note, CreatedAt FROM OrderStatusHistory WHERE OrderId = ? ORDER BY CreatedAt, HistoryId', [$orderId]);
    return $o;
}

/**
 * فروشنده بخش خودش از سفارش را به وضعیت جدید می‌برد.
 * @return string|null پیام خطا، یا null در صورت موفقیت
 */
// فروشنده وضعیت بخش خودش از سفارش را تغییر می‌دهد
function seller_set_order_status(array $seller, int $orderId, string $new, string $tracking = ''): ?string
{
    $sellerId = (int) $seller['SellerId'];
    if (!isset(order_status_labels()[$new])) {
        return 'Unknown status.';
    }
    // برای وضعیت «ارسال‌شده» کد رهگیری لازم است
    if ($new === 'shipped' && !v_len($tracking, 3, 60)) {
        return 'Please enter a tracking code (3-60 characters) before marking the order as shipped.';
    }

    try {
        return db_transaction(function () use ($seller, $sellerId, $orderId, $new, $tracking) {
            // قفل کردن اقلام و بررسی مجاز بودن تغییر
            $items = db_all('SELECT OrderItemId, ProductId, Quantity, Status FROM OrderItems WHERE OrderId = ? AND SellerId = ? FOR UPDATE', [$orderId, $sellerId]);
            if (!$items) {
                return 'Order not found.';                   // سفارش فروشنده‌های دیگر را هم پوشش می‌دهد
            }
            $current = $items[0]['Status'];
            if (!in_array($new, allowed_next_statuses($current), true)) {
                return 'This order cannot move from "' . order_status_label($current) . '" to "' . order_status_label($new) . '".';
            }

            // ذخیره‌ی وضعیت جدید
            if ($new === 'shipped') {
                db_exec('UPDATE OrderItems SET Status = ?, TrackingCode = ? WHERE OrderId = ? AND SellerId = ?', [$new, $tracking, $orderId, $sellerId]);
            } else {
                db_exec('UPDATE OrderItems SET Status = ? WHERE OrderId = ? AND SellerId = ?', [$new, $orderId, $sellerId]);
            }

            // اگر لغو شد، کتاب‌ها به موجودی برمی‌گردند
            if ($new === 'cancelled') {                       // برگرداندن موجودی
                foreach ($items as $it) {
                    db_exec('UPDATE Products SET Stock = Stock + ?, SoldCount = CASE WHEN SoldCount >= ? THEN SoldCount - ? ELSE 0 END WHERE ProductId = ?',
                        [(int) $it['Quantity'], (int) $it['Quantity'], (int) $it['Quantity'], (int) $it['ProductId']]);
                }
            }

            // افزودن به تاریخچه و محاسبه‌ی دوباره‌ی وضعیت سفارش
            $note = $seller['ShopName'] . ': ' . order_status_label($new) . ($new === 'shipped' ? ' (tracking ' . $tracking . ')' : '');
            db_exec('INSERT INTO OrderStatusHistory (OrderId, Status, Note, ChangedBy) VALUES (?, ?, ?, ?)', [$orderId, $new, $note, $seller['UserId']]);

            $all = db_all('SELECT Status FROM OrderItems WHERE OrderId = ?', [$orderId]);
            $derived = derive_order_status(array_column($all, 'Status'));
            db_exec('UPDATE Orders SET Status = ?, UpdatedAt = NOW() WHERE OrderId = ?', [$derived, $orderId]);

            // پرداخت‌ها
            // به‌روزرسانی پرداخت: پرداخت‌شده هنگام تحویل، برگشت‌خورده یا ناموفق هنگام لغو
            if ($derived === 'delivered') {
                db_exec('UPDATE Payments SET Status = \'paid\', PaidAt = COALESCE(PaidAt, NOW()) WHERE OrderId = ? AND Status = \'pending\'', [$orderId]);
            } elseif ($derived === 'cancelled') {
                db_exec('UPDATE Payments SET Status = CASE WHEN Status = \'paid\' THEN \'refunded\' ELSE \'failed\' END WHERE OrderId = ?', [$orderId]);
            }

            $o = db_one('SELECT UserId, OrderNumber FROM Orders WHERE OrderId = ?', [$orderId]);
            // خبر دادن به مشتری
            notify((int) $o['UserId'], 'Order ' . $o['OrderNumber'] . ': ' . order_status_label($new),
                $seller['ShopName'] . ' updated your order.', 'customer/orders.php?id=' . $orderId);
            return null;
        });
    } catch (PDOException $e) {
        log_error($e);
        return 'Could not update the order. Please try again.';
    }
}

/** مشتری تا وقتی هیچ فروشنده‌ای آماده‌سازی را شروع نکرده می‌تواند لغو کند. */
// آیا مشتری هنوز می‌تواند این سفارش را لغو کند؟
function customer_can_cancel(array $order): bool
{
    if (!in_array($order['Status'], ['pending_payment', 'paid'], true)) {
        return false;
    }
    foreach ($order['items'] as $i) {
        if (!in_array($i['Status'], ['pending_payment', 'paid', 'cancelled'], true)) {
            return false;
        }
    }
    return true;
}

/** خروجی @return string|null پیام خطا */
// لغو توسط مشتری: برگشت موجودی، برگشت وجه، آزاد کردن کد تخفیف و خبر به فروشنده‌ها
function customer_cancel_order(int $userId, int $orderId): ?string
{
    return db_transaction(function () use ($userId, $orderId) {
        $o = db_one('SELECT OrderId, OrderNumber, Status, CouponId FROM Orders WHERE OrderId = ? AND UserId = ? FOR UPDATE', [$orderId, $userId]);
        if (!$o) {
            return 'Order not found.';
        }
        $o['items'] = db_all('SELECT ProductId, SellerId, Quantity, Status FROM OrderItems WHERE OrderId = ? FOR UPDATE', [$orderId]);
        if (!customer_can_cancel($o)) {
            return 'This order can no longer be cancelled. Please contact the store.';
        }
        $sellers = [];
        foreach ($o['items'] as $i) {
            if ($i['Status'] === 'cancelled') continue;
            db_exec('UPDATE Products SET Stock = Stock + ?, SoldCount = CASE WHEN SoldCount >= ? THEN SoldCount - ? ELSE 0 END WHERE ProductId = ?',
                [$i['Quantity'], $i['Quantity'], $i['Quantity'], $i['ProductId']]);
            $sellers[(int) $i['SellerId']] = true;
        }
        db_exec("UPDATE OrderItems SET Status = 'cancelled' WHERE OrderId = ?", [$orderId]);
        db_exec("UPDATE Orders SET Status = 'cancelled', UpdatedAt = NOW() WHERE OrderId = ?", [$orderId]);
        db_exec("UPDATE Payments SET Status = CASE WHEN Status = 'paid' THEN 'refunded' ELSE 'failed' END WHERE OrderId = ?", [$orderId]);
        if ($o['CouponId']) {
            db_exec('UPDATE Coupons SET UsedCount = UsedCount - 1 WHERE CouponId = ? AND UsedCount > 0', [$o['CouponId']]);
        }
        db_exec("INSERT INTO OrderStatusHistory (OrderId, Status, Note, ChangedBy) VALUES (?, 'cancelled', 'Cancelled by the customer', ?)", [$orderId, $userId]);
        foreach (array_keys($sellers) as $sid) {
            $su = db_val('SELECT UserId FROM Sellers WHERE SellerId = ?', [$sid]);
            if ($su) notify((int) $su, 'Order ' . $o['OrderNumber'] . ' cancelled', 'The customer cancelled this order.', 'seller/orders.php?id=' . $orderId);
        }
        return null;
    });
}
