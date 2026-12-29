<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها، همراه توابع مشترک حساب
$u = require_role('customer');
require ROOT_PATH . '/includes/panel/account.php';
$errors = []; $pwError = null; $delError = null;

// پردازش فرم‌ها
if (is_post()) {
    csrf_verify();
    // به‌روزرسانی مشخصات شخصی
    if (post('action') === 'profile') {
        $first = post('first_name'); $last = post('last_name'); $email = strtolower(post('email')); $phone = post('phone');
        if (!v_len($first, 2, 60)) $errors['first_name'] = 'First name must be 2-60 characters.';
        if (!v_len($last, 2, 60))  $errors['last_name']  = 'Last name must be 2-60 characters.';
        if (!v_email($email))      $errors['email']      = 'Enter a valid email address.';
        if ($phone !== '' && !v_phone($phone)) $errors['phone'] = 'Enter a valid phone number.';
        // ایمیل نباید متعلق به شخص دیگری باشد
        if (!$errors && db_val('SELECT 1 FROM Users WHERE Email = ? AND UserId <> ?', [$email, $u['UserId']])) {
            $errors['email'] = 'This email is used by another account.';
        }
        if (!$errors) {
            db_exec('UPDATE Users SET FirstName = ?, LastName = ?, Email = ?, Phone = ?, UpdatedAt = NOW() WHERE UserId = ?',
                [$first, $last, $email, $phone !== '' ? $phone : null, $u['UserId']]);
            flash('success', 'Your profile was updated.');
            redirect('customer/profile.php');
        }
    // حذف حساب (رمز لازم است)
    } elseif (post('action') === 'delete_account') {
        $delError = delete_account($u, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if ($delError === null) {
            logout_user();
            session_start();
            session_regenerate_id(true);
            flash('success', 'Your account was deleted.');
            redirect('index.php');
        }
    // تغییر عکس یا رمز
    } else {
        $pwError = account_actions($u, 'customer/profile.php');
    }
}
panel_begin('customer', 'profile', 'My Profile');
$v = fn($k, $d) => isset($_POST[$k]) ? e($_POST[$k]) : e($d);
?>
<?php /* فرم مشخصات شخصی */ ?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">Personal information</h1>
    <form method="post" class="row g-3" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div class="col-md-6"><label class="form-label" for="f_first_name">First Name</label><input id="f_first_name" name="first_name" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" value="<?= $v('first_name', $u['FirstName']) ?>" required><?= field_error($errors, 'first_name') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_last_name">Last Name</label><input id="f_last_name" name="last_name" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" value="<?= $v('last_name', $u['LastName']) ?>" required><?= field_error($errors, 'last_name') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_email">Email</label><input id="f_email" name="email" type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= $v('email', $u['Email']) ?>" required><?= field_error($errors, 'email') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_phone">Phone</label><input id="f_phone" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= $v('phone', $u['Phone'] ?? '') ?>"><?= field_error($errors, 'phone') ?></div>
        <div class="col-12"><button class="btn btn-primary">Save changes</button></div>
    </form>
</div>
<?php /* کادرهای عکس و رمز */ ?>
<?php account_blocks($u, $pwError); ?>
<?php /* کادر حذف حساب */ ?>
<div class="glass-card p-3 p-md-4">
    <h2 class="h5">Delete account</h2>
    <p class="text-secondary small">Your personal details, addresses, wishlist and reviews are removed. Past orders stay in the store records. This cannot be undone.</p>
    <?php if ($delError): ?><div class="alert alert-danger" role="alert"><?= e($delError) ?></div><?php endif; ?>
    <form method="post" class="row g-2 m-0"><?= csrf_field() ?><input type="hidden" name="action" value="delete_account">
        <div class="col-md-5"><label class="visually-hidden" for="delPw">Password</label><input id="delPw" type="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password"></div>
        <div class="col-md-auto"><button class="btn btn-outline-danger" data-confirm="Permanently delete your account?">Delete my account</button></div>
    </form>
</div>
<?php panel_end();
