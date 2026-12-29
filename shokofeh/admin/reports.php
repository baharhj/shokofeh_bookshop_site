<?php
require __DIR__ . '/../includes/init.php';
// مدیر: گزارش‌های فروش
$u = require_role('admin');

// جمع‌ها و برترین کتاب‌ها، فروشنده‌ها و دسته‌ها
$r = sales_report(null);
$tables = [
    'Best-selling books' => db_all("SELECT oi.ProductTitle AS Name, SUM(oi.Quantity) AS Qty, SUM(oi.LineTotal) AS Amount FROM OrderItems oi WHERE oi.Status <> 'cancelled' GROUP BY oi.ProductId, oi.ProductTitle ORDER BY Qty DESC, Amount DESC LIMIT 10"),
    'Sales by seller' => db_all("SELECT s.ShopName AS Name, SUM(oi.Quantity) AS Qty, SUM(oi.LineTotal) AS Amount FROM OrderItems oi INNER JOIN Sellers s ON s.SellerId = oi.SellerId WHERE oi.Status <> 'cancelled' GROUP BY s.SellerId, s.ShopName ORDER BY Amount DESC LIMIT 10"),
    'Sales by category' => db_all("SELECT c.Name, SUM(oi.Quantity) AS Qty, SUM(oi.LineTotal) AS Amount FROM OrderItems oi INNER JOIN Products p ON p.ProductId = oi.ProductId INNER JOIN Categories c ON c.CategoryId = p.CategoryId WHERE oi.Status <> 'cancelled' GROUP BY c.CategoryId, c.Name ORDER BY Amount DESC"),
];
panel_begin('admin', 'reports', 'Reports');
?>
<h1 class="h4 mb-3">Sales reports</h1>
<p class="text-secondary">Book sales before shipping, tax and coupons. Cancelled items are excluded.</p>
<?php /* کارت‌های خلاصه */ ?>
<div class="stat-grid mb-4">
    <?= panel_stat('bi-cash-stack', money($r['all']['Amount']), 'All-time book sales') ?>
    <?= panel_stat('bi-bag', (int) $r['all']['Orders'], 'Orders') ?>
    <?= panel_stat('bi-book', (int) $r['all']['Qty'], 'Books sold') ?>
</div>
<?php /* نمودارهای روزانه و ماهانه */ ?>
<div class="mb-4"><?= sales_chart('Daily, last 14 days', $r['days']) ?></div>
<div class="mb-4"><?= sales_chart('Monthly, last 12 months', $r['months']) ?></div>
<?php /* جدول‌های برترین‌ها */ ?>
<?php foreach ($tables as $title => $rows): ?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h2 class="h5"><?= e($title) ?></h2>
    <?php if (!$rows) { echo '<p class="text-secondary mb-0">No sales yet.</p>'; } else { ?>
    <div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Copies</th><th>Sales</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><?= e($row['Name']) ?></td><td><?= (int) $row['Qty'] ?></td><td><?= e(money($row['Amount'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php } ?>
</div>
<?php endforeach; panel_end();
