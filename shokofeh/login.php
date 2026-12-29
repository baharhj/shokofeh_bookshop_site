<?php
require __DIR__ . '/includes/init.php';

// مقصد بعد از ورود (فقط آدرس‌های داخلی پذیرفته می‌شود)
$next  = safe_next(post('next') ?: get('next'), '');
$error = null;

// اگر از قبل وارد شده
if (is_logged_in()) {                                   // حالت «از تب دیگری وارد شده» را هم پوشش می‌دهد
    redirect(destination_after_login($next, user_role()));
}
// بررسی ایمیل و رمز
if (is_post()) {
    csrf_verify();
    [$error, $role] = attempt_login($_POST);
    if ($error === null) {
        redirect(destination_after_login($next, $role)); // اول POST، بعد 303 و سپس GET
    }
}

$pageTitle = 'Login';
$noIndex = true;
require __DIR__ . '/includes/header.php';
?>
<?php /* فرم ورود */ ?>
<section class="section">
    <div class="container-xxl">
        <div class="glass-card auth-card" style="max-width:480px">
            <h1 class="h3 mb-3 text-center">Login</h1>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php render_login_form($next, 'plf'); ?>
            <p class="text-center mt-4 mb-0">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
