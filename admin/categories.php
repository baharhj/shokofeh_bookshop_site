<?php
require __DIR__ . '/../includes/init.php';
// مدیر: مدیریت دسته‌بندی کتاب‌ها
$u = require_role('admin');

$errors = [];
// پردازش حذف یا ذخیره
if (is_post()) {
    csrf_verify();
    $cid = post_int('id');
    if (post('action') === 'delete') {
        // دسته‌ای که کتاب دارد حذف نمی‌شود
        if (db_val('SELECT 1 FROM Products WHERE CategoryId = ? LIMIT 1', [$cid])) {
            flash('danger', 'This category still has books. Move them first, or hide the category instead.');
        } else {
            db_exec('DELETE FROM Categories WHERE CategoryId = ?', [$cid]);
            flash('success', 'Category deleted.');
        }
        redirect('admin/categories.php');
    }
    // خواندن و اعتبارسنجی فیلدها
    $name = post('name'); $desc = post('description'); $sort = max(0, min(9999, post_int('sort_order')));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(post('slug') ?: $name)), '-');
    if (!v_len($name, 2, 80)) $errors['name'] = 'Name must be 2-80 characters.';
    if ($slug === '' || strlen($slug) > 80) $errors['slug'] = 'Enter an address using Latin letters, numbers and dashes.';
    elseif (db_val('SELECT 1 FROM Categories WHERE (Slug = ? OR Name = ?) AND CategoryId <> ?', [$slug, $name, $cid])) $errors['name'] = 'A category with this name or address already exists.';
    if (mb_strlen($desc) > 300) $errors['description'] = 'Description is too long (max 300).';
    if (!$errors) {
        $vals = [$name, $slug, $desc ?: null, $sort, post('is_active') === '1' ? 1 : 0];
        if ($cid > 0) {
            // ویرایش یا افزودن
            db_exec('UPDATE Categories SET Name=?, Slug=?, Description=?, SortOrder=?, IsActive=?, UpdatedAt=NOW() WHERE CategoryId = ?', [...$vals, $cid]);
        } else {
            db_insert('INSERT INTO Categories (Name, Slug, Description, SortOrder, IsActive) VALUES (?,?,?,?,?)', $vals);
        }
        flash('success', 'Category saved.');
        redirect('admin/categories.php');
    }
}
// خواندن دسته‌ها همراه تعداد کتاب
$rows = db_all('SELECT c.*, (SELECT COUNT(*) FROM Products p WHERE p.CategoryId = c.CategoryId AND p.IsDeleted = 0) AS Books FROM Categories c ORDER BY SortOrder, Name');
$edit = null;
foreach ($rows as $r) { if ((int) $r['CategoryId'] === (is_post() ? post_int('id') : get_int('edit'))) $edit = $r; }
panel_begin('admin', 'categories', 'Categories');
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">Categories</h1>
<?php /* جدول دسته‌ها */ ?>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Books</th><th>Order</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $cid = (int) $r['CategoryId']; ?>
        <tr><td><?= e($r['Name']) ?></td><td><?= (int) $r['Books'] ?></td><td><?= (int) $r['SortOrder'] ?></td><td><?= (int) $r['IsActive'] ? '<span class="badge bg-success">Visible</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
            <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $cid ?>#form">Edit</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $cid ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this category?">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<div class="glass-card p-3 p-md-4" id="form">
    <h2 class="h5 mb-3"><?= $edit ? 'Edit category' : 'New category' ?></h2>
<?php /* فرم افزودن و ویرایش */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($edit['CategoryId'] ?? 0) ?>">
        <?= form_field('name', 'Name', ['col' => 'col-md-5', 'errors' => $errors, 'value' => $edit['Name'] ?? '', 'attrs' => 'required maxlength="80"']) ?>
        <?= form_field('slug', 'Web address (optional)', ['col' => 'col-md-5', 'errors' => $errors, 'value' => $edit['Slug'] ?? '', 'attrs' => 'maxlength="80"']) ?>
        <?= form_field('sort_order', 'Order', ['type' => 'number', 'col' => 'col-md-2', 'value' => $edit['SortOrder'] ?? '0', 'attrs' => 'min="0"']) ?>
        <?= form_field('description', 'Description', ['errors' => $errors, 'value' => $edit['Description'] ?? '', 'attrs' => 'maxlength="300"']) ?>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" <?= (is_post() ? post('is_active') === '1' : (!$edit || (int) $edit['IsActive'])) ? 'checked' : '' ?>><label class="form-check-label" for="act">Visible in the store</label></div></div>
        <div class="col-12"><button class="btn btn-primary">Save category</button> <?php if ($edit): ?><a class="btn btn-link" href="<?= e(url('admin/categories.php')) ?>">Cancel</a><?php endif; ?></div>
    </form>
</div>
<?php panel_end();
