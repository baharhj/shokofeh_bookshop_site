<?php
require __DIR__ . '/../includes/init.php';

/* فقط اولین مدیر را می‌سازد. از همین کامپیوتر مجاز است، یا روی سرور با app.setup_key */
// وقتی یک مدیر وجود داشته باشد این صفحه 404 می‌دهد
if (db_val('SELECT 1 FROM Users WHERE RoleId = 3 LIMIT 1')) {
    render_error_page(404, 'Page not found', 'The page you are looking for does not exist.');
}
// فقط از همین کامپیوتر یا با کلید راه‌اندازی مجاز است
$key = (string) cfg('app.setup_key', '');
// «همین کامپیوتر» یعنی آدرس loopback که با localhost باز شده و از پروکسی رد نشده
$host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$local = $key === '' && in_array(client_ip(), ['127.0.0.1', '::1'], true)
    && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) && empty($_SERVER['HTTP_X_FORWARDED_FOR']);
if (!$local && $key === '') {
    render_error_page(403, 'Setup is locked', 'Set app.setup_key in config/config.local.php to create the first administrator.');
}
$errors = [];
// اعتبارسنجی و ساخت اولین مدیر
if (is_post()) {
    csrf_verify();
    $first = post('first_name'); $last = post('last_name'); $email = strtolower(post('email'));
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    // محدود کردن تلاش برای حدس زدن
    if (!rate_limit('setup', client_ip(), 10, 3600)) $errors['setup_key'] = 'Too many attempts. Try again later.';
    elseif (!$local && !hash_equals($key, post('setup_key'))) $errors['setup_key'] = 'Wrong setup key.';
    if (!v_len($first, 2, 60)) $errors['first_name'] = 'First name must be 2-60 characters.';
    if (!v_len($last, 2, 60)) $errors['last_name'] = 'Last name must be 2-60 characters.';
    if (!v_email($email) || db_val('SELECT 1 FROM Users WHERE Email = ?', [$email])) $errors['email'] = 'Enter an email that is not in use.';
    if ($msg = v_password($pass)) $errors['password'] = $msg;
    if (!$errors) {
        // ساخت مدیر و ورود او
        $id = db_insert('INSERT INTO Users (RoleId, FirstName, LastName, Email, PasswordHash) VALUES (3, ?, ?, ?, ?)', [$first, $last, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        login_user($id);
        flash('success', 'The administrator account is ready.');
        redirect('admin/index.php');
    }
}
$pageTitle = 'First-time setup';
$noIndex = true;
require ROOT_PATH . '/includes/header.php';
?>
<section class="section"><div class="container-xxl"><div class="glass-card auth-card">
    <h1 class="h3 mb-2 text-center">Create the administrator</h1>
    <p class="text-secondary text-center">This page disappears once an administrator exists.</p>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?>
<?php /* فرم راه‌اندازی */ ?>
        <?php if (!$local) echo form_field('setup_key', 'Setup key', ['type' => 'password', 'errors' => $errors, 'attrs' => 'required']); elseif (isset($errors['setup_key'])) echo '<div class="alert alert-danger">' . e($errors['setup_key']) . '</div>'; ?>
        <?= form_field('first_name', 'First name', ['col' => 'col-md-6', 'errors' => $errors, 'attrs' => 'required']) ?>
        <?= form_field('last_name', 'Last name', ['col' => 'col-md-6', 'errors' => $errors, 'attrs' => 'required']) ?>
        <?= form_field('email', 'Email', ['type' => 'email', 'errors' => $errors, 'attrs' => 'required']) ?>
        <?= form_field('password', 'Password', ['type' => 'password', 'errors' => $errors, 'attrs' => 'required autocomplete="new-password"']) ?>
        <div class="col-12"><button class="btn btn-primary w-100">Create administrator</button></div>
    </form>
</div></div></section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
