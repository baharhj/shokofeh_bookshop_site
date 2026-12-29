<?php
declare(strict_types=1);

/* =====================================================================
   توابع کمکی عمومی
   ===================================================================== */

// خواندن یک تنظیم با مسیر نقطه‌دار، مثلا cfg('db.host')
function cfg(string $path, $default = null)
{
    $value = $GLOBALS['SHK_CONFIG'] ?? [];
    foreach (explode('.', $path) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** امن‌سازی خروجی HTML (محافظت در برابر XSS) */
// امن کردن متن قبل از چاپ در HTML (جلوگیری از حمله‌ی XSS)
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// آیا درخواست فعلی با HTTPS است؟
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

// آیا این درخواست از جاوااسکریپت (AJAX/API) است و پاسخ JSON می‌خواهد؟
function is_ajax_request(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}

/** پیشوند آدرس پروژه ('' در ریشه‌ی وب و '/shokofeh' در زیرپوشه) */
// پیدا کردن پوشه‌ای که پروژه در آن نصب شده
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    // آدرس پایه‌ای که دستی تنظیم شده اولویت دارد
    $configured = (string) cfg('app.base_url', '');
    if ($configured !== '') {
        return $base = '/' . trim($configured, '/');
    }
    // متغیر SCRIPT_NAME آدرس اسکریپت در حال اجرا و SCRIPT_FILENAME فایل آن روی دیسک است. با حذف
    // بخش داخل پروژه از آدرس، پیشوند به دست می‌آید. با زیرپوشه، Alias و symlink کار می‌کند.
    // وگرنه مسیر فایل روی دیسک با آدرس آن مقایسه می‌شود تا پیشوند پیدا شود
    $file = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $root = str_replace('\\', '/', (string) realpath(ROOT_PATH));
    $name = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($file !== '' && $root !== '' && str_starts_with($file, $root . '/')) {
        $rel = substr($file, strlen($root));                       // مثلا /seller/index.php
        if (strlen($name) >= strlen($rel) && strcasecmp(substr($name, -strlen($rel)), $rel) === 0) {
            return $base = rtrim(substr($name, 0, -strlen($rel)), '/');
        }
    }
    return $base = '';
}

/** ساخت آدرس یک فایل پروژه، مثلا url('products.php?id=3'). هر بخش مسیر کدگذاری می‌شود. */
// ساختن لینک امن به یکی از صفحه‌های پروژه
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $cut = strcspn($path, '?#');
    $file = implode('/', array_map(fn($seg) => rawurlencode(rawurldecode($seg)), explode('/', substr($path, 0, $cut))));
    return base_url() . '/' . $file . substr($path, $cut);
}

/** آدرس فایل ثابت با مهر نسخه، تا مرورگر کش کند ولی نسخه‌ی جدید را هم بگیرد. */
// لینک فایل CSS/JS/عکس همراه شماره‌ی نسخه تا کش مرورگر تازه شود
function asset(string $path): string
{
    $file = ROOT_PATH . '/' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** مسیر درخواست فعلی نسبت به ریشه‌ی پروژه، مثلا "checkout.php?x=1" */
// مسیر صفحه‌ی فعلی (برای برگشتن به آن بعد از ورود)
function current_path(): string
{
    return app_relative((string) ($_SERVER['REQUEST_URI'] ?? ''));
}

/** تبدیل "/shokofeh/a.php" یا "shokofeh/a.php" یا "a.php" به مسیر نسبی "a.php" */
// حذف نام پوشه‌ی پروژه از ابتدای مسیر
function app_relative(string $path): string
{
    $path = ltrim($path, '/');
    $base = ltrim(base_url(), '/');
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = ltrim(substr($path, strlen($base)), '/');
    }
    return $path;
}

/** هدایت داخل همین سایت. ‎$path نسبت به پروژه است. */
// فرستادن مرورگر به صفحه‌ی دیگری از همین سایت و توقف
function redirect(string $path, int $code = 303): void
{
    if ($code === 302 && !is_post()) {
        $code = 302;
    }
    header('Location: ' . url(safe_next($path, 'index.php')), true, $code);
    exit;
}

/**
 * فقط مسیر نسبی یک صفحه‌ی PHP همین پروژه پذیرفته می‌شود (محافظت از open redirect).
 * در غیر این صورت ‎$fallback برگردانده می‌شود.
 */
// بررسی آدرس «برگشت» تا کاربر به سایت دیگری فرستاده نشود
function safe_next(?string $next, string $fallback = 'index.php'): string
{
    $next = (string) $next;
    // رد کردن مقدار خالی، خیلی بلند، خارجی یا دارای پروتکل
    if ($next === '' || strlen($next) > 500 || preg_match('#[\x00-\x20\\\\]#', $next) || str_starts_with($next, '//')
        || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $next)) {
        return $fallback;
    }
    // فقط فایل ‎.php موجود در خود پروژه پذیرفته شود
    $next = app_relative($next);
    $file = substr($next, 0, strcspn($next, '?#'));
    if ($file === '') {
        return 'index.php';
    }
    if (str_contains(rawurldecode($file), '..') || !preg_match('#^[A-Za-z0-9_\-/]+\.php$#', $file) || !is_file(ROOT_PATH . '/' . $file)) {
        return $fallback;
    }
    return $next;
}

// آیا فرم با متد POST ارسال شده؟
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// خواندن یک مقدار متنی از POST و حذف فاصله‌های اضافه
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// خواندن یک مقدار متنی از آدرس صفحه
function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// خواندن یک عدد صحیح از آدرس صفحه
function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return (is_string($v) && preg_match('/^\d{1,10}$/', $v)) ? (int) $v : $default;
}

// خواندن یک عدد صحیح از POST
function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? null;
    return (is_string($v) && preg_match('/^-?\d{1,10}$/', $v)) ? (int) $v : $default;
}

/** پر کردن دوباره‌ی فیلد فرم بعد از خطای اعتبارسنجی */
// نگه داشتن نوشته‌ی کاربر وقتی فرم دوباره نمایش داده می‌شود
function old(string $key, $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return e(is_string($v) ? $v : $default);
}

// ثبت خطا در فایل storage/logs/error.log
function log_error(Throwable|string $e): void
{
    $dir = ROOT_PATH . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . ($e instanceof Throwable
        ? get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine()
        : $e) . PHP_EOL;
    @file_put_contents($dir . '/error.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * پاسخ یک‌دست API: ‏{"status": "success"|"error", "message": "...", "data": {...}}
 * خطاهای اعتبارسنجی در data.errors هستند (فیلد => پیام).
 */
// فرستادن پاسخ JSON استاندارد {status, message, data} و توقف
function api_response(string $status, string $message = '', array $data = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => $status, 'message' => $message, 'data' => (object) $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// میان‌بر برای پاسخ JSON موفق
function api_ok(string $message = '', array $data = [], int $code = 200): void
{
    api_response('success', $message, $data, $code);
}

// میان‌بر برای پاسخ JSON خطا
function api_error(string $message, int $code = 400, array $data = []): void
{
    api_response('error', $message, $data, $code);
}

/* ---------- پیام‌های یک‌باره (flash) ---------- */
// ذخیره‌ی پیامی که فقط یک بار در صفحه‌ی بعد نمایش داده شود
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

// چاپ پیام‌های ذخیره‌شده به صورت هشدار Bootstrap و پاک کردن آن‌ها
function flash_render(): string
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    $html = '';
    foreach ($items as $f) {
        $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">' . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    return $html;
}

/* ---------- پول و تاریخ ---------- */
// توابع پول: محاسبه با «سنت» کامل تا خطای گرد کردن پیش نیاید
function cents($amount): int
{
    return (int) round(((float) $amount) * 100);
}

// تبدیل سنت به مبلغ اعشاری
function from_cents(int $cents): float
{
    return $cents / 100;
}

// نمایش قیمت همراه نماد پول فروشگاه
function money($amount): string
{
    return (string) setting('currency_symbol') . number_format((float) $amount, 2, '.', ',');
}

// نمایش تاریخ (در صورت نیاز همراه ساعت)
function fmt_date($value, bool $withTime = false): string
{
    if (!$value) {
        return '—';
    }
    $ts = $value instanceof DateTimeInterface ? $value->getTimestamp() : strtotime((string) $value);
    return $ts ? date($withTime ? 'Y-m-d H:i' : 'Y-m-d', $ts) : '—';
}

/** مقدار برای <input type="datetime-local"> */
// قالب تاریخ برای فیلد ورودی datetime-local
function dt_local($value): string
{
    $ts = $value ? strtotime((string) $value) : false;
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

/* ---------- وضعیت‌های سفارش ---------- */
// نام‌های خوانای وضعیت‌های سفارش
function order_status_labels(): array
{
    return [
        'pending_payment' => 'Awaiting payment',
        'paid'            => 'Paid',
        'processing'      => 'Processing',
        'ready_to_ship'   => 'Ready to ship',
        'shipped'         => 'Shipped',
        'delivered'       => 'Delivered',
        'cancelled'       => 'Cancelled',
    ];
}

// عنوان یک وضعیت سفارش
function order_status_label(string $status): string
{
    return order_status_labels()[$status] ?? $status;
}

// برچسب رنگی HTML برای وضعیت سفارش
function order_status_badge(string $status): string
{
    $class = [
        'pending_payment' => 'bg-warning text-dark',
        'paid'            => 'bg-info text-dark',
        'processing'      => 'bg-primary',
        'ready_to_ship'   => 'bg-secondary',
        'shipped'         => 'bg-dark',
        'delivered'       => 'bg-success',
        'cancelled'       => 'bg-danger',
    ][$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . e(order_status_label($status)) . '</span>';
}

/* ---------- توابع اعتبارسنجی ---------- */
// اعتبارسنجی: آدرس ایمیل
function v_email(string $v): bool
{
    return strlen($v) <= 190 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
}

// اعتبارسنجی: شماره تلفن
function v_phone(string $v): bool
{
    return (bool) preg_match('/^\+?[0-9][0-9\s\-()]{6,22}$/', $v);
}

// اعتبارسنجی: طول متن بین حداقل و حداکثر
function v_len(string $v, int $min, int $max): bool
{
    $l = mb_strlen($v);
    return $l >= $min && $l <= $max;
}

/** قانون رمز: ۸ تا ۷۲ نویسه، حداقل یک حرف و یک رقم */
// اعتبارسنجی: قوانین رمز عبور؛ پیام خطا یا null برمی‌گرداند
function v_password(string $v): ?string
{
    if (strlen($v) < 8)  return 'Password must be at least 8 characters.';
    if (strlen($v) > 72) return 'Password must be at most 72 characters.';
    if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/\d/', $v)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/* ---------- صفحه‌بندی ---------- */
// محاسبه‌ی تعداد صفحه‌ها و نقطه‌ی شروع در SQL
function paginate(int $total, int $page, int $perPage): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page  = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage, 'offset' => ($page - 1) * $perPage];
}

// ساختن لینک شماره صفحه‌ها
function pagination_html(array $p, array $query = [], string $pageParam = 'page'): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    // ساخت لینک یک صفحه با حفظ فیلترهای فعلی
    $link = function (int $n) use ($query, $pageParam): string {
        $q = array_filter($query, fn($v) => $v !== '' && $v !== null);
        $q[$pageParam] = $n;
        return '?' . http_build_query($q);
    };
    // دکمه‌ی قبلی، شماره صفحه‌ها و دکمه‌ی بعدی
    $html = '<nav class="mt-4" aria-label="Pagination"><ul class="pagination justify-content-center flex-wrap">';
    $html .= '<li class="page-item' . ($p['page'] <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($link(max(1, $p['page'] - 1))) . '">&laquo;</a></li>';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $html .= '<li class="page-item' . ($i === $p['page'] ? ' active' : '') . '"><a class="page-link" href="' . e($link($i)) . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($p['page'] >= $p['pages'] ? ' disabled' : '') . '"><a class="page-link" href="' . e($link(min($p['pages'], $p['page'] + 1))) . '">&raquo;</a></li>';
    return $html . '</ul></nav>';
}

/** امن کردن متن کاربر برای استفاده در الگوی LIKE در MySQL (بک‌اسلش نویسه‌ی escape پیش‌فرض است) */
// علامت‌های % و _ که کاربر در جستجو تایپ می‌کند حرف معمولی حساب شوند
function like_escape(string $s): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

// آدرس IP بازدیدکننده
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/**
 * محدودیت دفعات با دیتابیس: حداکثر ‎$max بار در هر ‎$seconds ثانیه برای این کار و کلید.
 * اگر از حد بگذرد false برمی‌گرداند.
 */
// محدود کردن تعداد تکرار یک کار (ذخیره در دیتابیس)
function rate_limit(string $action, string $key, int $max, int $seconds): bool
{
    // ثبت این تلاش در شمارنده‌ی همان کار و همان کلید
    $bucket = hash('sha256', $action . '|' . $key);
    db_exec('DELETE FROM RateLimits WHERE ExpiresAt < NOW()');
    db_exec('INSERT INTO RateLimits (Bucket, Hits, ExpiresAt) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE Hits = Hits + 1', [$bucket, $seconds]);
    return (int) db_val('SELECT Hits FROM RateLimits WHERE Bucket = ?', [$bucket]) <= $max;
}

/**
 * ورودی API با POST: بدنه‌ی JSON (php://input) یا فرم معمولی/چندبخشی.
 * مقدارهای JSON در ‎$_POST کپی می‌شوند تا post() و post_int() برای هر دو کار کنند.
 */
// خواندن ورودی API از بدنه‌ی JSON یا فرم معمولی
function api_input(): array
{
    if (str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
        $raw = (string) file_get_contents('php://input', false, null, 0, 65536);
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            api_error('The request body is not valid JSON.', 400);
        }
        $_POST = array_map(fn($v) => is_scalar($v) ? (string) $v : '', $data);
    }
    return $_POST;
}
