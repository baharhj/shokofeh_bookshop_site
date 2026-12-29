<?php
require __DIR__ . '/../includes/init.php';
// مدیر: مدیریت بنرهای صفحه‌ی اصلی (فقط مدیر)
$u = require_role('admin');

$errors = [];
// پردازش فرم: حذف یا ذخیره‌ی بنر
if (is_post()) {
    csrf_verify();
    $bid = post_int('id');
    $cur = $bid ? db_one('SELECT * FROM Banners WHERE BannerId = ?', [$bid]) : null;
    if (post('action') === 'delete' && $cur) {
        db_exec('DELETE FROM Banners WHERE BannerId = ?', [$bid]);
        delete_uploaded_image($cur['ImagePath']);
        flash('success', 'Banner deleted.');
        redirect('admin/banners.php');
    }
    // خواندن و اعتبارسنجی فیلدها
    $place = post('placement') === 'promo' ? 'promo' : 'hero';
    $title = post('title'); $tag = post('tag'); $body = post('body'); $link = post('link'); $btn = post('button');
    if (!v_len($title, 2, 150)) $errors['title'] = 'Title must be 2-150 characters.';
    if (mb_strlen($tag) > 60) $errors['tag'] = 'Max 60 characters.';
    if (mb_strlen($body) > 300) $errors['body'] = 'Max 300 characters.';
    if (mb_strlen($btn) > 40) $errors['button'] = 'Max 40 characters.';
    if ($link !== '' && (strlen($link) > 300 || !link_valid($link))) $errors['link'] = 'Use a page of this site (e.g. products.php) or a full https:// address.';
    $path = $cur['ImagePath'] ?? null;
    if (!$errors) {
        // آپلود عکس بنر
        $img = handle_image_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'banners', 1600);
        if ($img['error']) $errors['image'] = $img['error'];
        elseif ($img['path']) $path = $img['path'];
        elseif (!$path) $errors['image'] = 'Choose a picture.';
    }
    if (!$errors) {
        // ویرایش یا افزودن بنر
        $vals = [$place, $tag ?: null, $title, $body ?: null, $path, $link ?: null, $btn ?: null, max(0, min(9999, post_int('sort_order'))), post('is_active') === '1' ? 1 : 0];
        if ($cur) {
            db_exec('UPDATE Banners SET Placement=?, Tag=?, Title=?, Body=?, ImagePath=?, LinkUrl=?, ButtonText=?, SortOrder=?, IsActive=?, UpdatedAt=NOW() WHERE BannerId = ?', [...$vals, $bid]);
            if ($path !== $cur['ImagePath']) delete_uploaded_image($cur['ImagePath']);
        } else {
            db_insert('INSERT INTO Banners (Placement, Tag, Title, Body, ImagePath, LinkUrl, ButtonText, SortOrder, IsActive) VALUES (?,?,?,?,?,?,?,?,?)', $vals);
        }
        flash('success', 'Banner saved.');
        redirect('admin/banners.php');
    }
}
// خواندن بنرها و بنر در حال ویرایش
$rows = db_all('SELECT * FROM Banners ORDER BY Placement, SortOrder, BannerId');
$edit = null;
foreach ($rows as $r) { if ((int) $r['BannerId'] === (is_post() ? post_int('id') : get_int('edit'))) $edit = $r; }
panel_begin('admin', 'banners', 'Banners');
?>
<?php /* فهرست بنرها */ ?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">Banners</h1>
    <?php if (!$rows) echo empty_state('bi-images', 'No banners', 'Add one below.'); ?>
    <?php foreach ($rows as $r): $bid = (int) $r['BannerId']; ?>
        <div class="row-item d-flex flex-wrap align-items-center gap-3">
            <img class="thumb" src="<?= e(url($r['ImagePath'])) ?>" alt="" loading="lazy">
            <div class="flex-grow-1 min-w-0"><strong><?= e($r['Title']) ?></strong><div class="small text-secondary"><?= $r['Placement'] === 'hero' ? 'Top slider' : 'Promotion card' ?> · position <?= (int) $r['SortOrder'] ?> · <?= (int) $r['IsActive'] ? 'visible' : 'hidden' ?></div></div>
            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= $bid ?>#form">Edit</a>
            <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $bid ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this banner?">Delete</button></form>
        </div>
    <?php endforeach; ?>
</div>
<div class="glass-card p-3 p-md-4" id="form">
    <h2 class="h5 mb-3"><?= $edit ? 'Edit banner' : 'New banner' ?></h2>
<?php /* فرم افزودن و ویرایش */ ?>
    <form method="post" enctype="multipart/form-data" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($edit['BannerId'] ?? 0) ?>">
        <?= form_field('title', 'Title', ['col' => 'col-md-8', 'errors' => $errors, 'value' => $edit['Title'] ?? '', 'attrs' => 'required maxlength="150"']) ?>
        <?= form_field('placement', 'Where', ['type' => 'select', 'col' => 'col-md-4', 'value' => $edit['Placement'] ?? 'hero', 'options' => ['hero' => 'Top slider', 'promo' => 'Promotion card']]) ?>
        <?= form_field('tag', 'Small label', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['Tag'] ?? '', 'attrs' => 'maxlength="60"']) ?>
        <?= form_field('link', 'Link', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['LinkUrl'] ?? '', 'help' => 'e.g. products.php?discounted=1']) ?>
        <?= form_field('button', 'Button text', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['ButtonText'] ?? '', 'attrs' => 'maxlength="40"']) ?>
        <?= form_field('body', 'Text', ['errors' => $errors, 'value' => $edit['Body'] ?? '', 'attrs' => 'maxlength="300"']) ?>
        <div class="col-md-8"><label class="form-label" for="bImg">Picture</label><input id="bImg" type="file" name="image" class="form-control<?= isset($errors['image']) ? ' is-invalid' : '' ?>" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="bannerPreview"><?= field_error($errors, 'image') ?></div>
        <?= form_field('sort_order', 'Position', ['type' => 'number', 'col' => 'col-md-4', 'value' => $edit['SortOrder'] ?? '0', 'attrs' => 'min="0"']) ?>
        <div class="col-12"><img id="bannerPreview" class="rounded" style="max-width:100%;max-height:180px" src="<?= e($edit ? url($edit['ImagePath']) : image_url(null)) ?>" alt="Banner preview"></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="bact" <?= (is_post() ? post('is_active') === '1' : (!$edit || (int) $edit['IsActive'])) ? 'checked' : '' ?>><label class="form-check-label" for="bact">Visible</label></div></div>
        <div class="col-12"><button class="btn btn-primary">Save banner</button> <?php if ($edit): ?><a class="btn btn-link" href="<?= e(url('admin/banners.php')) ?>">Cancel</a><?php endif; ?></div>
    </form>
</div>
<?php panel_end();
