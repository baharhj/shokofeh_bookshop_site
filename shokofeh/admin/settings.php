<?php
require __DIR__ . '/../includes/init.php';
// مدیر: تنظیمات فروشگاه
$u = require_role('admin');

// همه‌ی تنظیمات به جز بخش‌های صفحه‌ی اصلی
$keys = array_values(array_diff(array_keys(setting_defs()), ['home_sections']));
$errors = [];
// اعتبارسنجی و ذخیره
if (is_post()) {
    csrf_verify();
    $errors = settings_save($_POST, $keys);
    if (!$errors) {
        flash('success', 'Settings saved.');
        redirect('admin/settings.php');
    }
}
panel_begin('admin', 'settings', 'Store settings');
?>
<div class="glass-card p-3 p-md-4">
    <h1 class="h4 mb-3">Store settings</h1>
    <?php if ($errors): ?><div class="alert alert-danger" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?>
<?php /* ساختن فیلد برای هر تنظیم */ ?>
        <?php foreach ($keys as $k): [$label, $type] = setting_defs()[$k];
            echo form_field($k, $label, ['type' => ['int' => 'number', 'number' => 'number'][$type] ?? $type, 'col' => $type === 'textarea' ? 'col-12' : 'col-md-6',
                'errors' => $errors, 'value' => setting($k), 'attrs' => $type === 'number' ? 'step="0.01" min="0"' : '']);
        endforeach; ?>
        <div class="col-12"><button class="btn btn-primary">Save settings</button></div>
    </form>
    <p class="small text-secondary mt-3 mb-0">Database, email (SMTP) and payment options live in <code>config/config.local.php</code> on the server.</p>
</div>
<?php panel_end();
