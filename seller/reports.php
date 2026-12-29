<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
// داده‌ی فروش و پرفروش‌های این فروشنده
$r = sales_report($u['SellerId']);
$top = db_all("SELECT oi.ProductTitle, SUM(oi.Quantity) AS Qty, SUM(oi.LineTotal) AS Amount FROM OrderItems oi
               WHERE oi.SellerId = ? AND oi.Status <> 'cancelled' GROUP BY oi.ProductId, oi.ProductTitle ORDER BY Qty DESC, Amount DESC LIMIT 10", [$u['SellerId']]);
panel_begin('seller', 'reports', 'Sales reports');
?>
<h1 class="h4 mb-3">Sales reports</h1>
<p class="text-secondary">Cancelled orders are excluded.</p>
<?php /* کارت‌های جمع */ ?>
<div class="stat-grid mb-4">
    <?= panel_stat('bi-cash-stack', money($r['all']['Amount']), 'All-time sales') ?>
    <?= panel_stat('bi-bag', (int) $r['all']['Orders'], 'Orders') ?>
    <?= panel_stat('bi-book', (int) $r['all']['Qty'], 'Books sold') ?>
</div>
<?php /* نمودارهای روزانه و ماهانه */ ?>
<div class="mb-4"><?= sales_chart('Daily, last 14 days', $r['days']) ?></div>
<div class="mb-4"><?= sales_chart('Monthly, last 12 months', $r['months']) ?></div>
<div class="glass-card p-3 p-md-4">
<?php /* جدول پرفروش‌ترین کتاب‌ها */ ?>
    <h2 class="h5">Best-selling books</h2>
    <?php if (!$top) { echo empty_state('bi-bar-chart', 'No sales yet', 'Your best sellers will appear here.'); } else { ?>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Book</th><th>Copies</th><th>Sales</th></tr></thead><tbody>
        <?php foreach ($top as $t): ?><tr><td><?= e($t['ProductTitle']) ?></td><td><?= (int) $t['Qty'] ?></td><td><?= e(money($t['Amount'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php } ?>
</div>
<?php panel_end();
