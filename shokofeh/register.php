<?php
require __DIR__ . '/includes/init.php';

// کاربر واردشده نیازی به ثبت‌نام ندارد
if (is_logged_in()) {
    redirect(home_for_role(user_role()));
}
$errors = [];
// ساخت حساب با محدودیت برای هر IP
if (is_post()) {
    csrf_verify();
    if (!rate_limit('register', client_ip(), 10, 3600)) {
        flash('danger', 'Too many new accounts from your network. Please try again later.');
        redirect('register.php');
    }
    $role = post('account_type') === 'seller' ? 'seller' : 'customer';
    [$uid, $errors] = register_user($_POST, $role);
    if ($uid) {
        login_user($uid);
        flash('success', 'Your account was created. Welcome!');
        redirect(home_for_role($role));
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<?php /* فرم ثبت‌نام */ ?>
<section class="section">
    <div class="container-xxl">
        <div class="glass-card auth-card">
            <h1 class="h3 mb-3 text-center">Create account</h1>
            <?php if ($errors): ?><div class="alert alert-danger" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
            <?php render_register_form($errors, 'prf'); ?>
            <p class="text-center mt-4 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Login</a></p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
