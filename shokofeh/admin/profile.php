<?php
require __DIR__ . '/../includes/init.php';
// مدیر: حساب شخصی
$u = require_role('admin');
require ROOT_PATH . '/includes/panel/account.php';
$errors = []; $pwError = null;
// ذخیره‌ی نام، یا پردازش فرم عکس و رمز
if (is_post()) {
    csrf_verify();
    if (post('action') === 'profile') {
        $first = post('first_name'); $last = post('last_name');
        if (!v_len($first, 2, 60)) $errors['first_name'] = 'First name must be 2-60 characters.';
        if (!v_len($last, 2, 60)) $errors['last_name'] = 'Last name must be 2-60 characters.';
        if (!$errors) {
            db_exec('UPDATE Users SET FirstName = ?, LastName = ?, UpdatedAt = NOW() WHERE UserId = ?', [$first, $last, $u['UserId']]);
            flash('success', 'Your profile was updated.');
            redirect('admin/profile.php');
        }
    } else {
        $pwError = account_actions($u, 'admin/profile.php');
    }
}
panel_begin('admin', 'profile', 'My account');
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">My account</h1>
<?php /* فرم پروفایل */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <?= form_field('first_name', 'First name', ['col' => 'col-md-6', 'errors' => $errors, 'value' => $u['FirstName']]) ?>
        <?= form_field('last_name', 'Last name', ['col' => 'col-md-6', 'errors' => $errors, 'value' => $u['LastName']]) ?>
        <div class="col-12"><button class="btn btn-primary">Save changes</button> <span class="text-secondary small ms-2">Login email: <?= e($u['Email']) ?></span></div>
    </form>
</div>
<?php /* کادرهای عکس و رمز */ ?>
<?php account_blocks($u, $pwError); panel_end();
