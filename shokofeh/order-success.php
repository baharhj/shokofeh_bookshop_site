<?php
require __DIR__ . '/includes/init.php';
// فقط مشتری؛ فقط سفارش خودش خوانده می‌شود
$me = require_role('customer');
$o  = customer_order($me['UserId'], get_int('id'));
if (!$o) {
    render_error_page(404, 'Order not found', 'We could not find this order.');
}
// صفحه‌ی تایید سفارش
$pageTitle = 'Order placed';
$noIndex = true;
require __DIR__ . '/includes/header.php';
$pay = $o['payment'];
?>
<section class="section"><div class="container-xxl"><div class="glass-card p-4 p-md-5 text-center mx-auto" style="max-width:720px">
    <i class="bi bi-check-circle-fill text-success" style="font-size:4rem"></i>
    <h1 class="mt-3">Thank you!</h1>
    <p class="lead">Your order <strong><?= e($o['OrderNumber']) ?></strong> was placed.</p>
    <p>Total: <strong><?= e(money($o['TotalAmount'])) ?></strong> · Status: <?= order_status_badge($o['Status']) ?></p>
<?php /* توضیح پرداخت */ ?>
    <?php if ($pay && $pay['Method'] === 'test'): ?>
        <div class="alert alert-warning">This was a <strong>simulated test payment</strong> (ref <?= e($pay['TransactionRef']) ?>). No money was charged.</div>
    <?php elseif ($pay): ?>
        <div class="alert alert-info">You chose <strong>pay on delivery</strong>. Please have the amount ready when your books arrive.</div>
    <?php endif; ?>
<?php /* دکمه‌های بعدی */ ?>
    <a class="btn btn-primary" href="<?= e(url('customer/orders.php?id=' . $o['OrderId'])) ?>">Track this order</a>
    <a class="btn btn-outline-primary mt-1" href="<?= e(url('products.php')) ?>">Continue shopping</a>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
