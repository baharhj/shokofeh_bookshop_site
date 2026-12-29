<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها
$u = require_role('customer');

// لغو سفارش
if (is_post()) {
    csrf_verify();
    $oid = post_int('order_id');
    $err = customer_cancel_order($u['UserId'], $oid);
    flash($err ? 'danger' : 'success', $err ?? 'Your order was cancelled.');
    redirect('customer/orders.php?id=' . $oid);
}

// جزئیات یک سفارش
$id = get_int('id');
if ($id > 0) {
    $o = customer_order($u['UserId'], $id);            // محدود به UserId: سفارش مشتری‌های دیگر «پیدا نشد» حساب می‌شود
    if (!$o) {
        render_error_page(404, 'Order not found', 'This order does not exist.');
    }
    panel_begin('customer', 'orders', 'Order ' . $o['OrderNumber']);
    $pay = $o['payment'];
    ?>
<?php /* شماره‌ی سفارش، وضعیت و دکمه‌ی لغو */ ?>
    <div class="glass-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h4 mb-0"><?= e($o['OrderNumber']) ?></h1><?= order_status_badge($o['Status']) ?>
        </div>
        <p class="text-secondary mb-0 mt-2">Placed on <?= e(fmt_date($o['CreatedAt'], true)) ?></p>
        <?php if (customer_can_cancel($o)): ?>
            <form method="post" class="mt-3 mb-0"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['OrderId'] ?>">
                <button class="btn btn-sm btn-outline-danger" data-confirm="Cancel this order?"><i class="bi bi-x-circle me-1"></i>Cancel order</button></form>
        <?php endif; ?>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
<?php /* کتاب‌های خریداری‌شده */ ?>
            <div class="glass-card p-4 mb-4">
                <h5>Purchased Books</h5><hr>
                <?php foreach ($o['items'] as $i): ?>
                    <div class="d-flex align-items-center mb-3">
                        <img src="<?= e(image_url($i['ImagePath'])) ?>" class="thumb me-3" alt="" loading="lazy">
                        <div class="flex-grow-1 min-w-0">
                            <a class="fw-semibold text-decoration-none" href="<?= e(url('product-details.php?id=' . (int) $i['ProductId'])) ?>"><?= e($i['ProductTitle']) ?></a><br>
                            <small class="text-secondary"><?= (int) $i['Quantity'] ?> × <?= e(money($i['UnitPrice'])) ?> · <?= e($i['ShopName']) ?></small><br>
                            <?= order_status_badge($i['Status']) ?>
                            <?php if ($i['TrackingCode']): ?><small class="ms-1">Tracking: <strong><?= e($i['TrackingCode']) ?></strong></small><?php endif; ?>
                            <?php if ($i['Status'] === 'delivered'): ?> <a class="small" href="<?= e(url('customer/reviews.php?product=' . (int) $i['ProductId'])) ?>">Write a review</a><?php endif; ?>
                        </div>
                        <strong><?= e(money($i['LineTotal'])) ?></strong>
                    </div>
                <?php endforeach; ?>
<?php /* ریز مبلغ */ ?>
                <hr>
                <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(money($o['Subtotal'])) ?></span></div>
                <?php if ((float) $o['DiscountAmount'] > 0): ?><div class="d-flex justify-content-between text-success"><span>Discount <?= $o['CouponCode'] ? '(' . e($o['CouponCode']) . ')' : '' ?></span><span>−<?= e(money($o['DiscountAmount'])) ?></span></div><?php endif; ?>
                <div class="d-flex justify-content-between"><span>Shipping</span><span><?= (float) $o['ShippingCost'] > 0 ? e(money($o['ShippingCost'])) : 'Free' ?></span></div>
                <div class="d-flex justify-content-between"><span>Tax</span><span><?= e(money($o['TaxAmount'])) ?></span></div>
                <div class="d-flex justify-content-between fs-5 mt-2"><strong>Total</strong><strong><?= e(money($o['TotalAmount'])) ?></strong></div>
            </div>
<?php /* آدرس ارسال و پرداخت */ ?>
            <div class="glass-card p-4">
                <h5>Shipping &amp; Payment</h5><hr>
                <p class="mb-1"><strong><?= e($o['ShipFullName']) ?></strong> · <?= e($o['ShipPhone']) ?></p>
                <p class="mb-3"><?= e($o['ShipAddress']) ?>, <?= e($o['ShipCity']) ?>, <?= e($o['ShipCountry']) ?> <?= e($o['ShipPostalCode']) ?></p>
                <?php if ($pay): ?>
                    <p class="mb-0">Payment: <strong><?= $pay['Method'] === 'test' ? 'Test payment (simulated)' : 'Pay on delivery' ?></strong> — <?= e(ucfirst($pay['Status'])) ?><?= $pay['PaidAt'] ? ' on ' . e(fmt_date($pay['PaidAt'], true)) : '' ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
<?php /* خط زمانی وضعیت */ ?>
            <div class="glass-card p-4">
                <h5>Order Tracking</h5><hr>
                <ul class="status-timeline">
                    <?php foreach (array_reverse($o['history']) as $h): ?>
                        <li><strong><?= e(order_status_label($h['Status'])) ?></strong><br><small class="text-secondary"><?= e(fmt_date($h['CreatedAt'], true)) ?><?= $h['Note'] ? ' — ' . e($h['Note']) : '' ?></small></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <a class="btn btn-link mt-3" href="<?= e(url('customer/orders.php')) ?>">&larr; All orders</a>
    <?php
    panel_end();
    exit;
}

// در غیر این صورت فهرست همه‌ی سفارش‌ها با صفحه‌بندی
$total = (int) db_val('SELECT COUNT(*) FROM Orders WHERE UserId = ?', [$u['UserId']]);
$pg = paginate($total, get_int('page', 1), 10);
$orders = customer_orders($u['UserId'], $pg['offset'], 10);
panel_begin('customer', 'orders', 'My Orders');
?>
<?php /* جدول سفارش‌ها */ ?>
<div class="glass-card p-4">
    <h1 class="h4 mb-3">My orders</h1>
    <?php if (!$orders): ?>
        <div class="text-center py-5"><i class="bi bi-bag-x fs-1 text-secondary"></i><h5 class="mt-3">No orders yet</h5><p class="text-secondary">Your purchased books will appear here.</p>
            <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Browse books</a></div>
    <?php else: ?>
        <div class="table-responsive"><table class="table align-middle panel-table">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($orders as $o): ?>
                <tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= (int) $o['ItemCount'] ?></td><td><?= e(money($o['TotalAmount'])) ?></td>
                    <td><?= order_status_badge($o['Status']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="?id=<?= (int) $o['OrderId'] ?>">Details</a></td></tr>
            <?php endforeach; ?></tbody></table></div>
        <?= pagination_html($pg) ?>
    <?php endif; ?>
</div>
<?php panel_end();
