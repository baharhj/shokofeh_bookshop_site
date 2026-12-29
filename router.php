<?php
/**
 * مسیریاب فقط برای سرور آزمایشی داخلی PHP:
 *     php -S localhost:8000 router.php
 * پوشه‌های خصوصی را می‌بندد (این سرور فایل‌های ‎.htaccess و web.config را نمی‌خواند).
 * روی IIS یا Apache لازم نیست.
 */
// یکسان‌سازی مسیر درخواستی
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$path = str_replace('\\', '/', $path);

// پنهان کردن پوشه‌ها و فایل‌های خصوصی
if (preg_match('#(^|/)(config|includes|storage|database|docs|tools|\.git)(/|$)#i', $path)
    || preg_match('#\.(sql|log|md)$#i', $path)
    || preg_match('#^/uploads/.*\.(php|phtml|phar|htaccess)$#i', $path)
    || str_contains($path, '..')) {
    http_response_code(404);
    echo 'Not found';
    return true;
}
// بقیه به صورت عادی ارائه می‌شوند
return false;   // سرور داخلی خودش فایل را ارائه یا اسکریپت PHP را اجرا کند
