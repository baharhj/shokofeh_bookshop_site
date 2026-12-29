<?php
/** افزودن و ویرایش کتاب (فروشنده و مدیر). متغیرهای ‎$p (ردیف یا null)، ‎$sid و ‎$backTo لازم‌اند و ‎$panelRole اختیاری است. */
$panelRole = $panelRole ?? 'seller';
$errors = [];
// ذخیره‌ی کتاب هنگام ارسال فرم
if (is_post()) {
    csrf_verify();
    [$newId, $errors] = product_save($_POST, $_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], $sid, $p);
    if ($newId) {
        flash('success', $p ? 'The book was updated.' : 'The book was added.');
        redirect($backTo);
    }
}
// جلد فعلی و گزینه‌های دسته
$cur = db_val('SELECT ImagePath FROM ProductImages WHERE ProductId = ? ORDER BY IsPrimary DESC, SortOrder LIMIT 1', [$p['ProductId'] ?? 0]);
$val = fn(string $col, $default = '') => $p[$col] ?? $default;
$selCat = isset($_POST['category_id']) ? post_int('category_id') : (int) ($p['CategoryId'] ?? 0);
$catOptions = [0 => 'Choose...'];
foreach (categories_all() as $c) {
    $catOptions[(int) $c['CategoryId']] = $c['Name'];
}
// چیدمان پنل
panel_begin($panelRole, 'products', $p ? 'Edit book' : 'Add book');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3"><?= $p ? 'Edit book' : 'Add a new book' ?></h1>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
<?php /* فیلدهای مشخصات کتاب */ ?>
    <form method="post" enctype="multipart/form-data" class="row g-3 m-0">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($p['ProductId'] ?? 0) ?>">
        <?= form_field('title', 'Title *', ['col' => 'col-md-8', 'errors' => $errors, 'value' => $val('Title'), 'attrs' => 'maxlength="200" required']) ?>
        <?= form_field('category_id', 'Category *', ['type' => 'select', 'col' => 'col-md-4', 'errors' => $errors, 'value' => $selCat, 'options' => $catOptions]) ?>
        <?= form_field('author', 'Author *', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $val('Author'), 'attrs' => 'maxlength="150" required']) ?>
        <?= form_field('publisher', 'Publisher', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $val('Publisher'), 'attrs' => 'maxlength="150"']) ?>
        <?= form_field('pages', 'Pages', ['col' => 'col-6 col-md-2', 'errors' => $errors, 'value' => $val('Pages'), 'attrs' => 'inputmode="numeric"']) ?>
        <?= form_field('language', 'Language', ['col' => 'col-6 col-md-2', 'errors' => $errors, 'value' => $val('Language', 'English'), 'attrs' => 'maxlength="40"']) ?>
        <?= form_field('description', 'Description', ['type' => 'textarea', 'errors' => $errors, 'value' => $val('Description'), 'attrs' => 'rows="4" maxlength="2000"']) ?>
<?php /* قیمت و موجودی */ ?>
        <?= form_field('price', 'Price (' . setting('currency_symbol') . ') *', ['type' => 'number', 'col' => 'col-md-4', 'errors' => $errors, 'value' => $val('Price'), 'attrs' => 'step="0.01" min="0" required',
            'help' => ($p && $p['DiscountPrice'] !== null) ? 'Discount price: ' . money($p['DiscountPrice']) : '']) ?>
        <?= form_field('stock', 'Stock *', ['col' => 'col-6 col-md-4', 'errors' => $errors, 'value' => $val('Stock', '0'), 'attrs' => 'inputmode="numeric" required']) ?>
        <?= form_field('low_stock', 'Low-stock alert at', ['col' => 'col-6 col-md-4', 'errors' => $errors, 'value' => $val('LowStockThreshold', '5'), 'attrs' => 'inputmode="numeric"']) ?>
<?php /* آپلود جلد و کلید انتشار */ ?>
        <div class="col-md-8">
            <label class="form-label" for="bookImage">Cover image (JPG, PNG, WEBP, GIF · max <?= round(cfg('uploads.max_bytes') / 1048576, 1) ?> MB)</label>
            <input id="bookImage" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control<?= isset($errors['image']) ? ' is-invalid' : '' ?>" data-preview="coverPreview">
            <?= field_error($errors, 'image') ?>
            <?php if ($cur): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rmImg"><label class="form-check-label" for="rmImg">Remove the current cover</label></div><?php endif; ?>
            <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" role="switch" name="is_published" value="1" id="pub" <?= (is_post() ? post('is_published') === '1' : (!$p || (int) $p['IsPublished'] === 1)) ? 'checked' : '' ?>><label class="form-check-label" for="pub">Published (visible in the store)</label></div>
        </div>
        <div class="col-md-4"><img id="coverPreview" src="<?= e(image_url($cur ?: null)) ?>" class="thumb" style="width:120px;height:165px" alt="Cover preview"></div>
        <div class="col-12"><button class="btn btn-primary"><?= $p ? 'Save changes' : 'Add book' ?></button> <a class="btn btn-link" href="<?= e(url($backTo)) ?>">Cancel</a></div>
    </form>
</div>
<?php panel_end();
