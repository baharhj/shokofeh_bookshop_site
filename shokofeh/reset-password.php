<?php
require __DIR__ . '/includes/init.php';

// بررسی توکن لینک ایمیل
$token = (string) ($_POST['token'] ?? ($_GET['token'] ?? ''));
$valid = reset_token_user($token) !== null;
$error = null;

// اعتبارسنجی و ذخیره‌ی رمز جدید
if ($valid && is_post()) {
    csrf_verify();
    $new = (string) ($_POST['password'] ?? '');
    if (($m = v_password($new)) !== null) {
        $error = $m;
    } elseif ($new !== (string) ($_POST['password_confirm'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        finish_password_reset($token, $new);
        flash('success', 'Your password was changed. You can log in now.');
        redirect('login.php');
    }
}
$pageTitle = 'Choose a new password';
$noIndex = true;
// توکن به سایت‌های دیگر لو نرود
header('Referrer-Policy: no-referrer');
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container-xxl"><div class="glass-card auth-card" style="max-width:520px">
    <h1 class="h3 mb-3 text-center">New Password</h1>
<?php /* پیام لینک نامعتبر یا فرم رمز جدید */ ?>
    <?php if (!$valid): ?>
        <div class="alert alert-danger">This reset link is invalid or has expired.</div>
        <a class="btn btn-primary w-100" href="<?= e(url('forgot-password.php')) ?>">Request a new link</a>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label class="form-label" for="np">New password</label>
            <input id="np" type="password" name="password" class="form-control mb-3" required autocomplete="new-password">
            <label class="form-label" for="np2">Confirm new password</label>
            <input id="np2" type="password" name="password_confirm" class="form-control mb-3" required autocomplete="new-password">
            <button class="btn btn-primary w-100" type="submit">Change password</button>
        </form>
    <?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
