<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// حذف، پنهان یا منتشر کردن کتاب
if (is_post()) {
    csrf_verify();
    $pid = post_int('product_id');
    // مالکیت در همه‌ی شرط‌های WHERE هست: فروشنده هرگز به کتاب فروشنده‌ی دیگر دست نمی‌زند
    $own = db_one('SELECT ProductId, Title FROM Products WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0', [$pid, $sid]);
    if (!$own) {
        flash('danger', 'Book not found.');
    } elseif (post('action') === 'delete') {
        product_delete($pid, $sid);
        flash('success', '"' . $own['Title'] . '" was deleted.');
    } elseif (post('action') === 'toggle') {
        db_exec('UPDATE Products SET IsPublished = 1 - IsPublished, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ?', [$pid, $sid]);
        flash('success', 'Publication status changed.');
    }
    redirect('seller/products.php');
}

// ساخت فیلترهای جستجو
$q = mb_substr(get('q'), 0, 80); $cat = get_int('category'); $status = get('status');
$where = ['p.SellerId = ?', 'p.IsDeleted = 0']; $params = [$sid];
if ($q !== '') { $like = '%' . like_escape($q) . '%'; $where[] = "(p.Title LIKE ? OR p.Author LIKE ?)"; array_push($params, $like, $like); }
if ($cat > 0) { $where[] = 'p.CategoryId = ?'; $params[] = $cat; }
if ($status === 'published') $where[] = 'p.IsPublished = 1';
if ($status === 'draft')     $where[] = 'p.IsPublished = 0';
if ($status === 'low')       $where[] = 'p.Stock <= p.LowStockThreshold';
$w = implode(' AND ', $where);
// شمردن و خواندن یک صفحه از کتاب‌ها
$total = (int) db_val("SELECT COUNT(*) FROM Products p WHERE $w", $params);
$pg = paginate($total, get_int('page', 1), 10);
$off = (int) $pg['offset'];
$rows = db_all(
    "SELECT v.ProductId, v.Title, v.Author, v.CategoryName, v.Price, v.EffectivePrice, v.HasDiscount, v.Stock, v.LowStockThreshold, p.IsPublished, v.ImagePath, v.SoldCount
     FROM vw_ProductCatalog v JOIN Products p ON p.ProductId = v.ProductId
     WHERE $w ORDER BY v.CreatedAt DESC, v.ProductId DESC LIMIT 10 OFFSET $off", $params);

panel_begin('seller', 'products', 'My Products');
?>
<?php /* عنوان و دکمه‌ی افزودن */ ?>
<div class="glass-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><h1 class="h4 mb-0">My products</h1>
        <a class="btn btn-primary" href="<?= e(url('seller/product-form.php')) ?>"><i class="bi bi-plus-lg"></i> Add book</a></div><hr>
<?php /* فرم فیلتر */ ?>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-4"><input class="form-control" aria-label="Search" name="q" placeholder="Search title or author" value="<?= e($q) ?>"></div>
        <div class="col-md-3"><select class="form-select" name="category" aria-label="Category"><option value="0">All categories</option>
            <?php foreach (categories_all() as $c): ?><option value="<?= (int) $c['CategoryId'] ?>" <?= $cat === (int) $c['CategoryId'] ? 'selected' : '' ?>><?= e($c['Name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><select class="form-select" name="status" aria-label="Status">
            <?php foreach (['' => 'Any status', 'published' => 'Published', 'draft' => 'Unpublished', 'low' => 'Low / out of stock'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>
    <?php if (!$rows): ?><p class="text-secondary">No books found.</p><?php else: ?>
<?php /* جدول کتاب‌ها با دکمه‌های عملیات */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th></th><th>Book</th><th>Category</th><th>Price</th><th>Stock</th><th>Sold</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $low = (int) $r['Stock'] <= (int) $r['LowStockThreshold']; ?>
        <tr>
            <td><img src="<?= e(image_url($r['ImagePath'])) ?>" class="thumb" alt="" loading="lazy"></td>
            <td><strong><?= e($r['Title']) ?></strong><br><small class="text-secondary"><?= e($r['Author']) ?></small></td>
            <td><?= e($r['CategoryName']) ?></td>
            <td><?= (int) $r['HasDiscount'] ? '<del class="text-muted">' . e(money($r['Price'])) . '</del><br>' : '' ?><?= e(money($r['EffectivePrice'])) ?></td>
            <td><span class="<?= $low ? 'badge bg-warning text-dark' : '' ?>"><?= (int) $r['Stock'] ?></span></td>
            <td><?= (int) $r['SoldCount'] ?></td>
            <td><?= (int) $r['IsPublished'] ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
            <td class="text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('seller/product-form.php?id=' . (int) $r['ProductId'])) ?>">Edit</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?= (int) $r['ProductId'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= (int) $r['IsPublished'] ? 'Hide' : 'Publish' ?></button></form>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= (int) $r['ProductId'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this book? It will disappear from the store.">Delete</button></form>
            </td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($pg, ['q' => $q, 'category' => $cat ?: '', 'status' => $status]) ?>
    <?php endif; ?>
</div>
<?php panel_end();
