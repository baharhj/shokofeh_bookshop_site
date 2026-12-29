<?php
declare(strict_types=1);
// بارگذاری برنامه
require __DIR__ . '/../includes/init.php';

/* درخواست POST با {action: login|register, ...}  و پاسخ {status, message, data:{redirect}|{errors}} */
// فقط POST
if (!is_post()) {
    api_error('Method not allowed.', 405);
}
$in = api_input();
$action = post('action');

// از قبل وارد شده (مثلا در تب دیگر): فقط به صفحه‌ی درست فرستاده شود
// اگر از قبل وارد شده: فقط هدایت شود
if (is_logged_in() && $action === 'login') {
    api_ok('You are already logged in.', ['redirect' => url(destination_after_login(post('next'), user_role()))]);
}
// بررسی توکن ضدجعل
csrf_verify();

// ورود
if ($action === 'login') {
    [$error, $role] = attempt_login($in);
    if ($error !== null) {
        api_error($error, 422);
    }
    api_ok('Login successful.', ['redirect' => url(destination_after_login(post('next'), $role))]);
}
// ثبت‌نام با محدودیت برای هر IP
if ($action === 'register') {
    if (!rate_limit('register', client_ip(), 10, 3600)) {
        api_error('Too many new accounts from your network. Please try again later.', 429);
    }
    $role = post('account_type') === 'seller' ? 'seller' : 'customer';
    [$uid, $errors] = register_user($in, $role);
    if (!$uid) {
        api_error('Please fix the highlighted fields.', 422, ['errors' => $errors]);
    }
    // وارد کردن کاربر جدید
    login_user($uid);
    flash('success', 'Your account was created. Welcome!');
    api_ok('Account created.', ['redirect' => url(home_for_role($role))], 201);
}
api_error('Unknown action.', 400);
