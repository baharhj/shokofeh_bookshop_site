<?php
/**
 * راه‌انداز مشترک: هر صفحه اول این فایل را include می‌کند.
 */
// حالت سخت‌گیر: PHP نوع داده‌ها را بی‌خبر تبدیل نمی‌کند
declare(strict_types=1);

// محافظ: این فایل راه‌انداز در هر درخواست فقط یک بار اجرا شود
if (defined('SHK_INIT')) {
    return;
}
// مشخص کردن پوشه‌ی اصلی پروژه و شروع بافر خروجی
define('SHK_INIT', true);
define('ROOT_PATH', dirname(__DIR__));
ob_start();                                    // تا وقتی درباره‌ی هدرها و هدایت تصمیم گرفته نشده، چیزی فرستاده نمی‌شود

// خواندن تنظیمات و گذاشتن آن در یک آرایه‌ی سراسری
$GLOBALS['SHK_CONFIG'] = require ROOT_PATH . '/config/config.php';

// اول از همه بارگذاری توابع کمکی و مدیریت خطا
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/errors.php';

// تنظیم منطقه‌ی زمانی و UTF-8 برای متن‌های چندبایتی مثل فارسی
date_default_timezone_set((string) cfg('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');

// تنظیم خطاها: همیشه در فایل لاگ ثبت شود و فقط در حالت دیباگ نمایش داده شود
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');
ini_set('display_errors', cfg('app.debug') ? '1' : '0');
error_reporting(E_ALL);
set_exception_handler('handle_exception');

/* ---------- هدرهای امنیتی ---------- */
// مقدار تصادفی که اجازه می‌دهد فقط اسکریپت‌های داخلی خودمان اجرا شوند (CSP nonce)
define('CSP_NONCE', base64_encode(random_bytes(16)));
if (PHP_SAPI !== 'cli') {
    // هدرهای امنیتی در برابر حدس نوع فایل، کلیک‌دزدی و نشت آدرس یا دسترسی دستگاه
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // سیاست امنیت محتوا: اسکریپت، استایل، عکس و فونت فقط از همین سایت بارگذاری شود
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . CSP_NONCE . "'; "
        . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    // هدر HSTS: به مرورگر می‌گوید همیشه از HTTPS استفاده کند
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header('Content-Type: text/html; charset=utf-8');
}

/* ---------- نشست (session) ---------- */
// نشست (session) فقط وقتی شروع شود که از قبل فعال نباشد
if (session_status() === PHP_SESSION_NONE) {
    // زمان مجاز بی‌کاری به ثانیه (حداقل ۱۰ دقیقه)
    $idle = max(600, (int) cfg('session.idle_timeout', 7200));
    // فقط شناسه‌ی نشستی که سرور ساخته و فقط از راه کوکی پذیرفته می‌شود
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    // پاک‌سازی خود PHP (پیش‌فرض ۲۴ دقیقه) نباید نشست را زودتر از مهلت ما حذف کند.
    ini_set('session.gc_maxlifetime', (string) $idle);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    // پوشه‌ی خصوصی، تا برنامه‌های دیگر روی سرور مشترک نتوانند این نشست‌ها را پاک کنند یا بخوانند.
    // فایل‌های نشست داخل پوشه‌ی storage خود پروژه نگه داشته می‌شوند
    $dir = ROOT_PATH . '/storage/sessions';
    if (is_dir($dir) && is_writable($dir) && ini_get('session.save_handler') === 'files') {
        session_save_path($dir);
    }
    // نام‌گذاری کوکی نشست و امن کردن آن (HttpOnly، SameSite و Secure روی HTTPS)
    session_name('SHOKOFEH_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // اگر کاربر مدت زیادی بی‌کار بوده، نشست منقضی شود
    if (isset($_SESSION['last_seen']) && (time() - (int) $_SESSION['last_seen']) > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    // ثبت زمان همین درخواست
    $_SESSION['last_seen'] = time();
}

// بارگذاری همه‌ی بخش‌های فروشگاه
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/payment.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/products.php';
require_once __DIR__ . '/components.php';

// در صورت نیاز، ورود دوباره‌ی کاربر با کوکی «مرا به خاطر بسپار»
remember_restore();                            // تبدیل کوکی «مرا به خاطر بسپار» به نشست
