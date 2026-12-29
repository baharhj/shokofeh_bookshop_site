<?php
declare(strict_types=1);

/* =====================================================================
   سبد خرید
   - مشتری واردشده: در جدول‌های Carts و CartItems (بعد از خروج و ورود می‌ماند)
   - مهمان: در نشست PHP و هنگام ورود با سبد دیتابیس ادغام می‌شود
   قیمت‌ها همیشه از دیتابیس خوانده می‌شوند و به هیچ داده‌ای از مرورگر اعتماد نمی‌شود.
   ===================================================================== */

/** خروجی @return array<int,int> یعنی شناسه‌ی کتاب => تعداد */
// سبد فعلی به صورت شناسه‌ی کتاب => تعداد
function cart_raw(): array
{
    $u = current_user();
    // مشتری واردشده: خواندن سبد از دیتابیس
    if ($u && $u['RoleName'] === 'customer') {
        $rows = db_all(
            'SELECT ci.ProductId, ci.Quantity FROM CartItems ci JOIN Carts c ON c.CartId = ci.CartId
             WHERE c.UserId = ? ORDER BY ci.AddedAt',
            [$u['UserId']]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['ProductId']] = (int) $r['Quantity'];
        }
        return $out;
    }
    // مهمان: خواندن سبد از نشست
    $cart = $_SESSION['cart'] ?? [];
    $out = [];
    foreach ($cart as $pid => $qty) {
        $out[(int) $pid] = (int) $qty;
    }
    return $out;
}

// پیدا کردن شناسه‌ی سبد مشتری (اگر نباشد ساخته می‌شود)
function cart_id_for(int $userId): int
{
    $id = db_val('SELECT CartId FROM Carts WHERE UserId = ?', [$userId]);
    return $id ? (int) $id : db_insert('INSERT INTO Carts (UserId) VALUES (?)', [$userId]);
}

// ذخیره‌ی تعداد یک کتاب (صفر یعنی حذف)
function cart_write_qty(int $productId, int $qty): void
{
    $u = current_user();
    // سبد دیتابیس برای مشتری
    if ($u && $u['RoleName'] === 'customer') {
        $cid = cart_id_for($u['UserId']);
        if ($qty <= 0) {
            db_exec('DELETE FROM CartItems WHERE CartId = ? AND ProductId = ?', [$cid, $productId]);
        } elseif (db_exec('UPDATE CartItems SET Quantity = ? WHERE CartId = ? AND ProductId = ?', [$qty, $cid, $productId]) === 0) {
            db_exec('INSERT INTO CartItems (CartId, ProductId, Quantity) VALUES (?, ?, ?)', [$cid, $productId, $qty]);
        }
        db_exec('UPDATE Carts SET UpdatedAt = NOW() WHERE CartId = ?', [$cid]);
        return;
    }
    // سبد نشست برای مهمان
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = $qty;
    // افزودن کتاب به سبد با رعایت موجودی و سقف هر کتاب
    }
}

/** خروجی @return array{ok:bool,message:string} */
function cart_add(int $productId, int $qty): array
{
    // فروشنده و مدیر نمی‌توانند خرید کنند
    if (!may_shop()) {
        return ['ok' => false, 'message' => 'This account cannot buy books. Please use a customer account.'];
    }
    // کتاب باید وجود داشته باشد و موجود باشد
    $p = catalog_get($productId);
    if (!$p) {
        return ['ok' => false, 'message' => 'This book is not available.'];
    }
    if ($p['Stock'] <= 0) {
        return ['ok' => false, 'message' => '"' . $p['Title'] . '" is out of stock.'];
    }
    // تعداد از موجودی و سقف فروشگاه بیشتر نشود
    $max = (int) setting('max_qty_per_item');
    $qty = max(1, min($max, $qty));
    $have = cart_raw()[$productId] ?? 0;
    $new = $have + $qty;
    $limit = min($p['Stock'], $max);
    $msg = '"' . $p['Title'] . '" was added to your cart.';
    if ($new > $limit) {
        $new = $limit;
        $msg = 'Only ' . $limit . ' copy/copies of "' . $p['Title'] . '" can be ordered; your cart was adjusted.';
    }
    cart_write_qty($productId, $new);
    return ['ok' => true, 'message' => $msg];
}

// تغییر تعداد یک ردیف سبد
function cart_set_qty(int $productId, int $qty): array
{
    if ($qty <= 0) {
        cart_write_qty($productId, 0);
        return ['ok' => true, 'message' => 'Item removed.'];
    }
    $p = catalog_get($productId);
    if (!$p || $p['Stock'] <= 0) {
        cart_write_qty($productId, 0);
        return ['ok' => false, 'message' => 'This book is no longer available and was removed.'];
    }
    $limit = min($p['Stock'], (int) setting('max_qty_per_item'));
    $msg = 'Quantity updated.';
    if ($qty > $limit) {
        $qty = $limit;
        $msg = 'Only ' . $limit . ' in stock.';
    }
    cart_write_qty($productId, $qty);
    return ['ok' => true, 'message' => $msg];
}

// حذف یک کتاب
function cart_remove(int $productId): void
{
    cart_write_qty($productId, 0);
}

// خالی کردن کل سبد
function cart_clear(): void
{
    $u = current_user();
    if ($u && $u['RoleName'] === 'customer') {
        db_exec('DELETE ci FROM CartItems ci JOIN Carts c ON c.CartId = ci.CartId WHERE c.UserId = ?', [$u['UserId']]);
    }
    unset($_SESSION['cart']);
}

// هنگام ورود، سبد مهمان به سبد دیتابیس منتقل می‌شود
function cart_merge_guest_into_user(int $userId): void
{
    $guest = $_SESSION['cart'] ?? [];
    if (!$guest) {
        return;
    }
    // کاربران غیرمشتری سبد ندارند
    $role = db_val('SELECT r.RoleName FROM Users u JOIN UserRoles r ON r.RoleId = u.RoleId WHERE u.UserId = ?', [$userId]);
    if ($role !== 'customer') {
        $_SESSION['cart'] = [];
        return;
    }
    $cid = cart_id_for($userId);
    $max = (int) setting('max_qty_per_item');
    // افزودن تک‌تک کتاب‌های مهمان بدون عبور از موجودی و سقف
    foreach ($guest as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        $p = catalog_get($pid);
        if (!$p || $p['Stock'] <= 0 || $qty <= 0) {
            continue;
        }
        $have = (int) db_val('SELECT Quantity FROM CartItems WHERE CartId = ? AND ProductId = ?', [$cid, $pid]);
        $new = min($have + $qty, $p['Stock'], $max);
        if ($have > 0) {
            db_exec('UPDATE CartItems SET Quantity = ? WHERE CartId = ? AND ProductId = ?', [$new, $cid, $pid]);
        } else {
            db_exec('INSERT INTO CartItems (CartId, ProductId, Quantity) VALUES (?, ?, ?)', [$cid, $pid, $new]);
        }
    }
    $_SESSION['cart'] = [];
}

/* ---------- کدهای تخفیف ---------- */

/** خروجی @return array{0:?array,1:?string} یعنی [ردیف کد، خطا] */
// بررسی اینکه کد تخفیف قابل استفاده است
function coupon_check(string $code, int $subtotalCents, bool $lock = false): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return [null, 'Enter a coupon code.'];
    }
    // قفل کردن ردیف کد تخفیف هنگام ثبت سفارش
    $hint = $lock ? ' FOR UPDATE' : '';
    $c = db_one("SELECT * FROM Coupons WHERE Code = ?$hint", [$code]);
    // فعال، در بازه‌ی تاریخ، زیر سقف استفاده و بالای حداقل خرید
    if (!$c || !(int) $c['IsActive']) return [null, 'This coupon code is not valid.'];
    $now = time();
    if ($c['StartsAt'] && strtotime((string) $c['StartsAt']) > $now)   return [null, 'This coupon is not active yet.'];
    if ($c['ExpiresAt'] && strtotime((string) $c['ExpiresAt']) < $now) return [null, 'This coupon has expired.'];
    if ($c['MaxUses'] !== null && (int) $c['UsedCount'] >= (int) $c['MaxUses']) return [null, 'This coupon has reached its usage limit.'];
    if ($subtotalCents < cents($c['MinOrderAmount'])) {
        return [null, 'This coupon needs a minimum order of ' . money($c['MinOrderAmount']) . '.'];
    }
    return [$c, null];
}

// مبلغ تخفیف به سنت (درصدی یا ثابت) و هرگز بیشتر از جمع خرید
function coupon_discount_cents(array $coupon, int $subtotalCents): int
{
    if ($coupon['DiscountType'] === 'percent') {
        $d = (int) round($subtotalCents * ((float) $coupon['DiscountValue']) / 100);
    } else {
        $d = cents($coupon['DiscountValue']);
    }
    return max(0, min($d, $subtotalCents));
}

/* ---------- خلاصه‌ی کامل (چیزی که پنل سبد و صفحه‌ی تسویه نشان می‌دهند) ---------- */

// جمع کامل سبد با قیمت‌هایی که از دیتابیس خوانده می‌شود
function cart_summary(): array
{
    $raw = cart_raw();
    $lines = [];
    $subtotal = 0;
    $count = 0;
    $changed = false;

    // خواندن اطلاعات فعلی همه‌ی کتاب‌های سبد
    if ($raw) {
        $ids = array_keys($raw);
        $rows = db_all('SELECT * FROM vw_ProductCatalog WHERE IsDeleted = 0 AND IsPublished = 1 AND ProductId IN (' . placeholders(count($ids)) . ')', $ids);
        $byId = [];
        foreach ($rows as $r) {
            $r = catalog_normalize($r);
            $byId[$r['ProductId']] = $r;
        }
        // ساخت هر ردیف؛ کتاب تمام‌شده حذف و تعداد به موجودی محدود می‌شود
        foreach ($raw as $pid => $qty) {
            $p = $byId[$pid] ?? null;
            if (!$p || $p['Stock'] <= 0) {
                cart_write_qty($pid, 0);          // کتاب حذف یا تمام شده: از سبد برداشته شود
                $changed = true;
                continue;
            }
            if ($qty > $p['Stock']) {              // موجودی بعد از افزودن کم شده است
                $qty = $p['Stock'];
                cart_write_qty($pid, $qty);
                $changed = true;
            }
            $unit = cents($p['EffectivePrice']);
            $line = $unit * $qty;
            $subtotal += $line;
            $count += $qty;
            $lines[] = [
                'id' => $pid, 'title' => $p['Title'], 'author' => $p['Author'], 'image' => image_url($p['ImagePath']),
                'qty' => $qty, 'stock' => $p['Stock'], 'unit_cents' => $unit, 'line_cents' => $line,
                'unit' => money(from_cents($unit)), 'line' => money(from_cents($line)),
                'old_price' => $p['HasDiscount'] ? money($p['Price']) : null,
            ];
        }
    }

    // اعمال کد تخفیف ذخیره‌شده اگر هنوز معتبر باشد
    $discount = 0;
    $couponCode = null;
    $couponError = null;
    if (!empty($_SESSION['coupon']) && $subtotal > 0) {
        [$c, $couponError] = coupon_check((string) $_SESSION['coupon'], $subtotal);
        if ($c) {
            $discount = coupon_discount_cents($c, $subtotal);
            $couponCode = $c['Code'];
        } else {
            unset($_SESSION['coupon']);
        }
    }
    // هزینه‌ی ارسال، مالیات و مبلغ نهایی
    $shipping = $subtotal > 0 ? cents(setting('shipping_cost')) : 0;
    $taxable  = $subtotal - $discount;
    $tax      = (int) round($taxable * (float) setting('tax_rate'));
    $total    = $taxable + $shipping + $tax;

    // برگرداندن مبلغ‌ها هم به صورت خام (سنت) و هم قالب‌بندی‌شده
    return [
        'lines' => $lines, 'count' => $count, 'changed' => $changed,
        'subtotal_cents' => $subtotal, 'discount_cents' => $discount, 'shipping_cents' => $shipping,
        'tax_cents' => $tax, 'total_cents' => $total,
        'subtotal' => money(from_cents($subtotal)), 'discount' => money(from_cents($discount)),
        'shipping' => $shipping > 0 ? money(from_cents($shipping)) : 'Free', 'tax' => money(from_cents($tax)),
        'total' => money(from_cents($total)),
        'coupon' => $couponCode, 'coupon_error' => $couponError,
    ];
}

// تعداد کل نسخه‌ها در سبد
function cart_count(): int
{
    return array_sum(cart_raw());
}
