<?php
require __DIR__ . '/includes/init.php';

// درخواست لینک بازیابی رمز
$sent = false; $devLink = null; $error = null;
if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    if (!v_email($email)) {
        $error = 'Please enter a valid email address.';
    // محدود کردن درخواست برای هر IP و هر ایمیل
    } elseif (!rate_limit('reset-ip', client_ip(), 10, 3600) || !rate_limit('reset-mail', $email, 3, 3600)) {
        $error = 'Too many requests. Please try again later.';
    } else {
        // ساخت لینک و ارسال آن با ایمیل
        $link = start_password_reset($email);
        $sent = true;                                   // چه حساب وجود داشته باشد چه نه، پاسخ یکسان است
        // نمایش لینک روی صفحه فقط در حالت دیباگ محلی
        if ($link && cfg('app.debug') && cfg('mail.transport') === 'log' && in_array(client_ip(), ['127.0.0.1', '::1'], true)) {
            $devLink = $link;                           // فقط برای راحتی هنگام توسعه
        }
    }
}
$pageTitle = 'Forgot password';
$noIndex = true;
require __DIR__ . '/includes/header.php';
?>
<?php /* فرم درخواست یا پیام تایید */ ?>
<section class="section"><div class="container-xxl"><div class="glass-card auth-card" style="max-width:520px">
    <h1 class="h3 mb-3 text-center">Reset Password</h1>
    <?php if ($sent): ?>
        <div class="alert alert-success">If an account exists for that email, a reset link has been prepared. The link is valid for 60 minutes.</div>
        <?php if ($devLink): ?>
            <div class="alert alert-warning small"><strong>Development mode:</strong> e-mail sending is not configured, so the link is shown here (and saved in <code>storage/logs/mail.log</code>):<br>
            <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a></div>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label class="form-label" for="fpEmail">Your account email</label>
            <input id="fpEmail" type="email" name="email" class="form-control mb-3" required value="<?= old('email') ?>">
            <button class="btn btn-primary w-100" type="submit">Send reset link</button>
        </form>
    <?php endif; ?>
    <p class="text-center mt-4 mb-0"><a href="<?= e(url('login.php')) ?>">Back to login</a></p>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
