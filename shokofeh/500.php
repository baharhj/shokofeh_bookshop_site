<?php
// صفحه‌ی خطای 500 برای Apache. عمدا به دیتابیس وابسته نیست.
// بارگذاری فقط چیزهای لازم (بدون دیتابیس)
define('ROOT_PATH', __DIR__);
$GLOBALS['SHK_CONFIG'] = require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/errors.php';
// فرستادن کد 500 و نمایش صفحه‌ی خطا
http_response_code(500);
echo error_page_html(500, 'Something went wrong', 'We could not complete your request. Please try again in a moment.');
