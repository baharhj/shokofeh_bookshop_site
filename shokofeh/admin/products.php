<?php
require __DIR__ . '/../includes/init.php';
// مدیر: همه‌ی کتاب‌ها
$u = require_role('admin');

// حذف، پنهان/منتشر کردن یا ویژه کردن کتاب
if (is_post()) {
    csrf_verify();
    $p = db_one('SELECT ProductId, SellerId, Title FROM Products WHERE ProductId = ? AND IsDeleted = 0', [post_int('product_id')]);
    if (!$p) {
        flash('danger', 'Book not found.');
    } elseif (post('action') === 'delete') {
        product_delete((int) $p['ProductId'], (int) $p['SellerId']);
        flash('success', '"' . $p['Title'] . '" was deleted.');
    } elseif (post('action') === 'toggle') {
        db_exec('UPDATE Products SET IsPublished = 1 - IsPublished, UpdatedAt = NOW() WHERE ProductId = ?', [$p['ProductId']]);
        flash('success', 'Publication status changed.');
    } elseif (post('action') === 'feature') {
        db_exec('UPDATE Products SET IsFeatured = 1 - IsFeatured, UpdatedAt = NOW() WHERE ProductId = ?', [$p['ProductId']]);
        flash('success', 'Featured list updated.');
    }
    redirect('admin/products.php');
}
// جستجو و صفحه‌بندی
$q = mb_substr(get('q'), 0, 80);
$where = 'p.IsDeleted = 0'; $params = [];
if ($q !== '') { $like = '%' . like_escape($q) . '%'; $where .= ' AND (p.Title LIKE ? OR p.Author LIKE ? OR s.ShopName LIKE ?)'; array_push($params, $like, $like, $like); }
$from = "FROM Products p INNER JOIN Sellers s ON s.SellerId = p.SellerId INNER JOIN Categories c ON c.CategoryId = p.CategoryId WHERE $where";
$pg = paginate((int) db_val("SELECT COUNT(*) $from", $params), get_int('page', 1), 15);
$rows = db_all("SELECT p.ProductId, p.Title, p.Author, p.Price, p.Stock, p.IsPublished, p.IsFeatured, p.ViewCount, s.ShopName, c.Name AS CategoryName $from ORDER BY p.CreatedAt DESC, p.ProductId DESC LIMIT 15 OFFSET " . (int) $pg['offset'], $params);
$sellers = db_all('SELECT SellerId, ShopName FROM Sellers ORDER BY ShopName');
panel_begin('admin', 'products', 'Books');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3">Books</h1>
    <div class="row g-2 mb-3">
<?php /* جعبه‌ی جستجو و انتخابگر «افزودن کتاب» */ ?>
        <form method="get" class="col-lg-7 d-flex gap-2"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Title, author or shop" aria-label="Search"><button class="btn btn-outline-primary">Search</button></form>
        <?php if ($sellers): ?>
        <form method="get" action="<?= e(url('admin/product-form.php')) ?>" class="col-lg-5 d-flex gap-2">
            <select name="seller" class="form-select" aria-label="Seller for the new book"><?php foreach ($sellers as $s): ?><option value="<?= (int) $s['SellerId'] ?>"><?= e($s['ShopName']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Add book</button></form>
        <?php else: ?><p class="col-lg-5 text-secondary small mb-0">Register a seller account before adding books.</p><?php endif; ?>
    </div>
    <?php if (!$rows) { echo empty_state('bi-book', 'No books found', 'Try another search.'); } else { ?>
<?php /* جدول کتاب‌ها با دکمه‌های عملیات */ ?>
    <div class="table-responsive"><table class="table align-middle panel-table"><thead><tr><th>Book</th><th>Shop</th><th>Category</th><th>Price</th><th>Stock</th><th>Views</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $pid = (int) $r['ProductId']; ?>
        <tr><td><strong><?= e($r['Title']) ?></strong><br><small class="text-secondary"><?= e($r['Author']) ?></small></td><td><?= e($r['ShopName']) ?></td><td><?= e($r['CategoryName']) ?></td><td><?= e(money($r['Price'])) ?></td><td><?= (int) $r['Stock'] ?></td><td><?= (int) $r['ViewCount'] ?></td>
            <td><?= (int) $r['IsPublished'] ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
            <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/product-form.php?id=' . $pid)) ?>">Edit</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary"><?= (int) $r['IsPublished'] ? 'Hide' : 'Publish' ?></button></form>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden" name="action" value="feature"><button class="btn btn-sm <?= (int) $r['IsFeatured'] ? 'btn-primary' : 'btn-outline-primary' ?>" aria-pressed="<?= (int) $r['IsFeatured'] ? 'true' : 'false' ?>" title="Show in the “Featured books” section of the home page"><i class="bi <?= (int) $r['IsFeatured'] ? 'bi-star-fill' : 'bi-star' ?>"></i> Feature</button></form>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this book?">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($pg, ['q' => $q]) ?>
    <?php } ?>
</div>
<?php panel_end();
