<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// تعیین، افزودن یا کم کردن موجودی
if (is_post()) {
    csrf_verify();
    $pid = post_int('product_id');
    $mode = post('mode');
    $amount = post('amount');
    if (!preg_match('/^\d{1,6}$/', $amount) || !in_array($mode, ['set', 'add', 'sub'], true)) {
        flash('danger', 'Enter a whole number (0 or more).');
    } else {
        $n = (int) $amount;
        // یک کوئری امن؛ موجودی هرگز منفی نمی‌شود
        // یک UPDATE محافظت‌شده: محدود به همین فروشنده و موجودی هرگز منفی نمی‌شود
        $sql = ['set' => 'UPDATE Products SET Stock = ?, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0',
                'add' => 'UPDATE Products SET Stock = Stock + ?, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0',
                'sub' => 'UPDATE Products SET Stock = Stock - ?, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0 AND Stock >= ?'][$mode];
        $params = $mode === 'sub' ? [$n, $pid, $sid, $n] : [$n, $pid, $sid];
        $rows = db_exec($sql, $params);
        if ($rows === 1) flash('success', 'Stock updated.');
        else flash('danger', $mode === 'sub' ? 'You cannot remove more copies than are in stock.' : 'Book not found.');
    }
    redirect('seller/inventory.php' . (get('low') === '1' ? '?low=1' : ''));
}

// خواندن کتاب‌ها، کم‌موجودها اول
$lowOnly = get('low') === '1';
$rows = db_all('SELECT ProductId, Title, Author, Stock, LowStockThreshold, SoldCount, IsPublished FROM Products
                WHERE SellerId = ? AND IsDeleted = 0' . ($lowOnly ? ' AND Stock <= LowStockThreshold' : '') . ' ORDER BY CASE WHEN Stock <= LowStockThreshold THEN 0 ELSE 1 END, Stock, Title', [$sid]);
$lowCount = 0; foreach ($rows as $r) { if ((int) $r['Stock'] <= (int) $r['LowStockThreshold']) $lowCount++; }

panel_begin('seller', 'inventory', 'Inventory');
?>
<?php /* جدول انبار */ ?>
<div class="glass-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><h1 class="h4 mb-0">Inventory</h1>
        <a class="btn btn-sm btn-outline-primary" href="?<?= $lowOnly ? '' : 'low=1' ?>"><?= $lowOnly ? 'Show all books' : 'Show only low stock' ?></a></div>
    <p class="text-secondary mt-2">Stock goes down automatically when an order is placed and returns when you cancel an order. Customers cannot buy more than the stock you have.</p><hr>
    <?php if (!$rows): ?><p class="text-secondary">Nothing to show.</p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Book</th><th>In stock</th><th>Alert at</th><th>Sold</th><th>Adjust</th></tr></thead><tbody>
    <?php foreach ($rows as $r): $stock = (int) $r['Stock']; $low = $stock <= (int) $r['LowStockThreshold']; ?>
        <tr>
            <td><strong><?= e($r['Title']) ?></strong><br><small class="text-secondary"><?= e($r['Author']) ?></small></td>
            <td><?php if ($stock === 0): ?><span class="badge bg-danger">Out of stock</span><?php elseif ($low): ?><span class="badge bg-warning text-dark"><?= $stock ?> — low</span><?php else: ?><span class="badge bg-success"><?= $stock ?></span><?php endif; ?></td>
            <td><?= (int) $r['LowStockThreshold'] ?></td><td><?= (int) $r['SoldCount'] ?></td>
<?php /* فرم تغییر موجودی */ ?>
            <td><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $r['ProductId'] ?>">
                <input name="amount" aria-label="Quantity" class="form-control form-control-sm" style="width:80px" inputmode="numeric" required placeholder="qty">
                <select name="mode" aria-label="Action" class="form-select form-select-sm" style="width:125px"><option value="add">Add (+)</option><option value="sub">Remove (−)</option><option value="set">Set to</option></select>
                <button class="btn btn-sm btn-primary">Apply</button></form></td>
        </tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php panel_end();
