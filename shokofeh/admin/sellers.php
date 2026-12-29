<?php
require __DIR__ . '/../includes/init.php';
// مدیر: فهرست فروشنده‌ها
$u = require_role('admin');

// هر فروشنده با تعداد کتاب و فروشش
$rows = db_all(
    "SELECT s.SellerId, s.ShopName, us.UserId, us.Email, us.IsActive,
            (SELECT COUNT(*) FROM Products p WHERE p.SellerId = s.SellerId AND p.IsDeleted = 0) AS Books,
            (SELECT COALESCE(SUM(oi.LineTotal), 0) FROM OrderItems oi WHERE oi.SellerId = s.SellerId AND oi.Status <> 'cancelled') AS Sales
     FROM Sellers s INNER JOIN Users us ON us.UserId = s.UserId ORDER BY s.ShopName");
panel_begin('admin', 'sellers', 'Sellers');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-2">Sellers</h1>
    <p class="text-secondary small">Disabling a seller signs them out and hides all of their books until you activate the account again.</p>
    <?php if (!$rows) { echo empty_state('bi-shop', 'No sellers yet', 'Sellers register from the sign-up page.'); } else { ?>
<?php /* جدول با دکمه‌ی غیرفعال/فعال کردن */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Shop</th><th>Email</th><th>Books</th><th>Sales</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['ShopName']) ?></td><td><?= e($r['Email']) ?></td><td><?= (int) $r['Books'] ?></td><td><?= e(money($r['Sales'])) ?></td>
            <td><?= (int) $r['IsActive'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Disabled</span>' ?></td>
            <td><form method="post" action="<?= e(url('admin/users.php')) ?>" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $r['UserId'] ?>">
                <button class="btn btn-sm <?= (int) $r['IsActive'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" data-confirm="<?= (int) $r['IsActive'] ? 'Disable this seller?' : 'Activate this seller?' ?>"><?= (int) $r['IsActive'] ? 'Disable' : 'Activate' ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php } ?>
</div>
<?php panel_end();
