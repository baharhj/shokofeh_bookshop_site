<?php
/**
 * بارگذار تنظیمات شکوفه. در این فایل رمز عبور ننویسید.
 * 
 * ۱. فایل config.sample.php همه‌ی تنظیمات را با پیش‌فرض امن دارد.
 * ۲. فایل config.local.php (کپی نمونه، که هرگز منتشر نمی‌شود) آن‌ها را جایگزین می‌کند.
 */
// شروع با تنظیمات پیش‌فرض
$config = require __DIR__ . '/config.sample.php';
// جایگزین کردن آن‌ها با تنظیمات خصوصی محلی، اگر وجود داشته باشد
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}
return $config;
