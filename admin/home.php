<?php
require __DIR__ . '/../includes/init.php';
// مدیر: انتخاب و چیدن بخش‌های صفحه‌ی اصلی
$u = require_role('admin');

// ذخیره‌ی انتخاب
if (is_post()) {
    csrf_verify();
    settings_save($_POST, ['home_sections']);
    flash('success', 'The home page was updated.');
    redirect('admin/home.php');
}
// اول بخش‌های انتخاب‌شده و بعد بقیه
$types = home_section_types();
$active = array_values(array_filter(explode(',', setting('home_sections')), fn($t) => isset($types[$t])));
$ordered = array_merge($active, array_values(array_diff(array_keys($types), $active)));
panel_begin('admin', 'home', 'Home page');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-2">Home page sections</h1>
    <p class="text-secondary">Choose which book lists appear and in what order. The lists are filled automatically: best sellers from real orders, new arrivals by date added, favourites from wishlists and reviews. An empty list is not shown.</p>
<?php /* چک‌باکس و جایگاه هر بخش */ ?>
    <form method="post" class="m-0"><?= csrf_field() ?>
        <?php foreach ($ordered as $i => $t): ?>
            <div class="inset p-3 mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="home_sections[]" value="<?= $t ?>" id="s_<?= $t ?>" <?= in_array($t, $active, true) ? 'checked' : '' ?>><label class="form-check-label" for="s_<?= $t ?>"><?= e($types[$t]) ?></label></div>
                <label class="d-flex align-items-center gap-2 small">Position <input type="number" class="form-control form-control-sm" style="width:80px" name="section_order[<?= $t ?>]" value="<?= $i + 1 ?>" min="1" max="9"></label>
            </div>
        <?php endforeach; ?>
        <button class="btn btn-primary mt-2">Save</button>
        <a class="btn btn-link mt-2" href="<?= e(url('admin/banners.php')) ?>">Manage banners</a>
    </form>
</div>
<?php panel_end();
