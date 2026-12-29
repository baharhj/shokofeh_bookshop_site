<?php
require __DIR__ . '/includes/init.php';

// خروج فقط با درخواست POST و توکن معتبر
if (is_post()) {
    csrf_verify();
    logout_user();
    session_start();                       // نشست خالی و تازه، فقط برای رساندن پیام
    session_regenerate_id(true);
    flash('success', 'You have been logged out.');
}
// برگشت به صفحه‌ی اصلی
redirect('index.php');
