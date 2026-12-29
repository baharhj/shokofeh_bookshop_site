<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// شمردن کتاب‌ها و سفارش‌ها بر اساس وضعیت
$prod = (int) db_val('SELECT COUNT(*) FROM Products WHERE SellerId = ? AND IsDeleted = 0', [$sid]);
$byStatus = [];
foreach (db_all('SELECT Status, COUNT(DISTINCT OrderId) AS N FROM OrderItems WHERE SellerId = ? GROUP BY Status', [$sid]) as $r) {
    $byStatus[$r['Status']] = (int) $r['N'];
}
$new        = ($byStatus['pending_payment'] ?? 0) + ($byStatus['paid'] ?? 0);
$processing = ($byStatus['processing'] ?? 0) + ($byStatus['ready_to_ship'] ?? 0) + ($byStatus['shipped'] ?? 0);
$done       = $byStatus['delivered'] ?? 0;
// مجموع فروش
$totalSales = (float) db_val("SELECT COALESCE(SUM(LineTotal), 0) FROM OrderItems WHERE SellerId = ? AND Status <> 'cancelled'", [$sid]);

// داده‌ی نمودار، آخرین سفارش‌ها و کتاب‌های کم‌موجود
$report = sales_report($sid);
$recent = seller_orders($sid, '', 0, 5);
$low = db_all('SELECT ProductId, Title, Stock, LowStockThreshold FROM Products WHERE SellerId = ? AND IsDeleted = 0 AND Stock <= LowStockThreshold ORDER BY Stock, Title LIMIT 8', [$sid]);

panel_begin('seller', 'index', 'Seller Dashboard');
?>
<?php /* خوش‌آمد و کارت‌های آمار */ ?>
<div class="glass-card p-4 mb-4"><h1 class="h4">Hello, <?= e($u['FirstName']) ?></h1><p class="text-secondary mb-0">Here is how <strong><?= e($u['ShopName']) ?></strong> is doing.</p></div>
<div class="stat-grid mb-4">
    <?= panel_stat('bi-book', $prod, 'Products') ?>
    <?= panel_stat('bi-bell', $new, 'New Orders') ?>
    <?= panel_stat('bi-hourglass-split', $processing, 'In Progress') ?>
    <?= panel_stat('bi-check2-circle', $done, 'Completed') ?>
    <?= panel_stat('bi-cash-stack', money($totalSales), 'Total Sales') ?>
    <?= panel_stat('bi-exclamation-triangle', count($low), 'Low-stock Books') ?>
</div>

<?php /* هشدار کمبود موجودی */ ?>
<?php if ($low): ?>
<div class="alert alert-warning"><strong>Low stock:</strong>
    <?php foreach ($low as $l): ?><a class="ms-2" href="<?= e(url('seller/inventory.php')) ?>"><?= e($l['Title']) ?> (<?= (int) $l['Stock'] ?>)</a><?php endforeach; ?>
</div>
<?php endif; ?>

<?php /* نمودار فروش */ ?>
<div class="mb-4"><?= sales_chart('Sales, last 14 days', $report['days']) ?></div>

<?php /* آخرین سفارش‌ها */ ?>
<div class="glass-card p-4">
    <div class="d-flex justify-content-between"><h2 class="h5 mb-0">Latest orders</h2><a href="<?= e(url('seller/orders.php')) ?>">View all</a></div><hr>
    <?php if (!$recent): ?><p class="text-secondary mb-0">No orders yet.</p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td><?= e($o['OrderNumber']) ?></td><td><?= e(fmt_date($o['CreatedAt'])) ?></td><td><?= e($o['ShipFullName']) ?></td><td><?= (int) $o['Items'] ?></td><td><?= e(money($o['Amount'])) ?></td><td><?= order_status_badge($o['Status']) ?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('seller/orders.php?id=' . (int) $o['OrderId'])) ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<?php panel_end();
