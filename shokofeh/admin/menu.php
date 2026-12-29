<?php
require __DIR__ . '/../includes/init.php';
// مدیر: مدیریت لینک‌های منوی سایت
$u = require_role('admin');

$errors = [];
// پردازش حذف یا ذخیره
if (is_post()) {
    csrf_verify();
    $mid = post_int('id');
    if (post('action') === 'delete') {
        db_exec('DELETE FROM MenuItems WHERE MenuItemId = ?', [$mid]);
        flash('success', 'Menu item deleted.');
        redirect('admin/menu.php');
    }
    // اعتبارسنجی عنوان و لینک
    $label = post('label'); $link = post('link');
    if (!v_len($label, 2, 40)) $errors['label'] = 'Label must be 2-40 characters.';
    if (strlen($link) > 300 || !link_valid($link)) $errors['link'] = 'Use a page of this site (e.g. about.php) or a full https:// address.';
    elseif (db_val('SELECT 1 FROM MenuItems WHERE Url = ? AND MenuItemId <> ?', [$link, $mid])) $errors['link'] = 'This link is already in the menu.';
    if (!$errors) {
        // ویرایش یا افزودن
        $vals = [$label, $link, max(0, min(9999, post_int('sort_order'))), post('is_active') === '1' ? 1 : 0];
        if ($mid) db_exec('UPDATE MenuItems SET Label=?, Url=?, SortOrder=?, IsActive=?, UpdatedAt=NOW() WHERE MenuItemId = ?', [...$vals, $mid]);
        else db_insert('INSERT INTO MenuItems (Label, Url, SortOrder, IsActive) VALUES (?,?,?,?)', $vals);
        flash('success', 'Menu saved.');
        redirect('admin/menu.php');
    }
}
// خواندن گزینه‌های منو
$rows = db_all('SELECT * FROM MenuItems ORDER BY SortOrder, MenuItemId');
$edit = null;
foreach ($rows as $r) { if ((int) $r['MenuItemId'] === (is_post() ? post_int('id') : get_int('edit'))) $edit = $r; }
panel_begin('admin', 'menu', 'Site menu');
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-2">Site menu</h1>
    <p class="text-secondary small">“Home”, “Books” and “Categories” are always shown; add the other links here.</p>
<?php /* جدول منو */ ?>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Label</th><th>Link</th><th>Order</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $mid = (int) $r['MenuItemId']; ?>
        <tr><td><?= e($r['Label']) ?></td><td><?= e($r['Url']) ?></td><td><?= (int) $r['SortOrder'] ?></td><td><?= (int) $r['IsActive'] ? 'Visible' : 'Hidden' ?></td>
            <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $mid ?>#form">Edit</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $mid ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this menu item?">Delete</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<div class="glass-card p-3 p-md-4" id="form">
    <h2 class="h5 mb-3"><?= $edit ? 'Edit link' : 'New link' ?></h2>
<?php /* فرم افزودن و ویرایش */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($edit['MenuItemId'] ?? 0) ?>">
        <?= form_field('label', 'Label', ['col' => 'col-md-5', 'errors' => $errors, 'value' => $edit['Label'] ?? '', 'attrs' => 'required maxlength="40"']) ?>
        <?= form_field('link', 'Link', ['col' => 'col-md-5', 'errors' => $errors, 'value' => $edit['Url'] ?? '', 'attrs' => 'required']) ?>
        <?= form_field('sort_order', 'Order', ['type' => 'number', 'col' => 'col-md-2', 'value' => $edit['SortOrder'] ?? '0', 'attrs' => 'min="0"']) ?>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="mact" <?= (is_post() ? post('is_active') === '1' : (!$edit || (int) $edit['IsActive'])) ? 'checked' : '' ?>><label class="form-check-label" for="mact">Visible</label></div></div>
        <div class="col-12"><button class="btn btn-primary">Save link</button> <?php if ($edit): ?><a class="btn btn-link" href="<?= e(url('admin/menu.php')) ?>">Cancel</a><?php endif; ?></div>
    </form>
</div>
<?php panel_end();
