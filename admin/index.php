<?php
require __DIR__ . '/../includes/init.php';
// داشبورد مدیر
$u = require_role('admin');

// آمار فروشگاه در یک کوئری
$s = db_one("SELECT
    (SELECT COUNT(*) FROM Users WHERE RoleId = 1) AS Customers,
    (SELECT COUNT(*) FROM Sellers) AS Sellers,
    (SELECT COUNT(*) FROM Products WHERE IsDeleted = 0) AS Books,
    (SELECT COUNT(*) FROM Orders) AS Orders,
    (SELECT COALESCE(SUM(TotalAmount), 0) FROM Orders WHERE Status <> 'cancelled') AS Revenue,
    (SELECT COUNT(*) FROM Messages WHERE IsRead = 0) AS Unread,
    (SELECT COUNT(*) FROM Products WHERE IsDeleted = 0 AND Stock <= LowStockThreshold) AS LowStock");
// داده‌ی فروش و آخرین سفارش‌ها
$report = sales_report(null);
$recent = db_all('SELECT OrderId, OrderNumber, CreatedAt, ShipFullName, TotalAmount, Status FROM Orders ORDER BY CreatedAt DESC, OrderId DESC LIMIT 6');

panel_begin('admin', 'index', 'Admin dashboard');
?>
<h1 class="h4 mb-3">Store overview</h1>
<?php /* کارت‌های آمار */ ?>
<div class="stat-grid mb-4">
    <?= panel_stat('bi-cash-stack', money($s['Revenue']), 'Order value') ?>
    <?= panel_stat('bi-bag', (int) $s['Orders'], 'Orders') ?>
    <?= panel_stat('bi-people', (int) $s['Customers'], 'Customers') ?>
    <?= panel_stat('bi-shop', (int) $s['Sellers'], 'Sellers') ?>
    <?= panel_stat('bi-book', (int) $s['Books'], 'Books') ?>
    <?= panel_stat('bi-exclamation-triangle', (int) $s['LowStock'], 'Low stock') ?>
    <?= panel_stat('bi-envelope', (int) $s['Unread'], 'Unread messages') ?>
</div>
<?php /* نمودار فروش */ ?>
<div class="mb-4"><?= sales_chart('Sales, last 14 days', $report['days']) ?></div>
<div class="glass-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Latest orders</h2><a href="<?= e(url('admin/orders.php')) ?>">View all</a></div>
    <?php if (!$recent) { echo empty_state('bi-bag', 'No orders yet', 'New orders will appear here.'); } else { ?>
<?php /* جدول آخرین سفارش‌ها */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= e($o['ShipFullName']) ?></td><td><?= e(money($o['TotalAmount'])) ?></td><td><?= order_status_badge($o['Status']) ?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/orders.php?id=' . (int) $o['OrderId'])) ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php } ?>
</div>
<?php panel_end();
