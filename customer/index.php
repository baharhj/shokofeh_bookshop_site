<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها
$u = require_role('customer');

// شمردن سفارش‌ها بر اساس پیشرفت
$st = db_one(
    "SELECT COUNT(*) AS Total,
            SUM(CASE WHEN Status IN ('pending_payment', 'paid', 'processing', 'ready_to_ship', 'shipped') THEN 1 ELSE 0 END) AS Active,
            SUM(CASE WHEN Status = 'delivered' THEN 1 ELSE 0 END) AS Delivered
     FROM Orders WHERE UserId = ?", [$u['UserId']]);
$recent = customer_orders($u['UserId'], 0, 5);

// داشبورد مشتری
panel_begin('customer', 'index', 'My Dashboard');
?>
<?php /* پیام خوش‌آمد */ ?>
<div class="glass-card p-4 mb-4">
    <h1 class="h4">Welcome back, <?= e($u['FirstName']) ?></h1>
    <p class="text-secondary mb-0">Manage your account, orders and saved books from here.</p>
</div>
<?php /* کارت‌های آمار */ ?>
<div class="stat-grid mb-4">
    <?= panel_stat('bi-bag', (int) $st['Total'], 'Total Orders') ?>
    <?= panel_stat('bi-hourglass-split', (int) $st['Active'], 'In Progress') ?>
    <?= panel_stat('bi-check2-circle', (int) $st['Delivered'], 'Delivered') ?>
</div>
<?php /* آخرین سفارش‌ها */ ?>
<div class="glass-card p-4">
    <div class="d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">Latest orders</h2><a href="<?= e(url('customer/orders.php')) ?>">View all</a></div>
    <hr>
    <?php if (!$recent): ?>
        <div class="text-center py-4"><i class="bi bi-bag-x fs-1 text-secondary"></i><h5 class="mt-3">No orders yet</h5>
            <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Start shopping</a></div>
    <?php else: ?>
        <div class="table-responsive"><table class="table align-middle panel-table">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= (int) $o['ItemCount'] ?></td>
                    <td><?= e(money($o['TotalAmount'])) ?></td><td><?= order_status_badge($o['Status']) ?></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('customer/orders.php?id=' . $o['OrderId'])) ?>">Details</a></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
    <?php endif; ?>
</div>
<?php panel_end();
