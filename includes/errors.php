<?php
declare(strict_types=1);

/** صفحه‌ی خطای مستقل: حتی وقتی دیتابیس قطع است استفاده می‌شود، پس نباید کوئری بزند. */
// ساختن صفحه‌ی خطای مستقل (404، 403، 500)
function error_page_html(int $code, string $title, string $message, string $detail = ''): string
{
    $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    // انتخاب آیکون برای این کد خطا
    $icon = $code === 404 ? 'book' : ($code === 403 ? 'lock' : 'warning');
    $art = [
        'book'    => '<path d="M4 6a2 2 0 0 1 2-2h5v16H6a2 2 0 0 1-2-2zM13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5z"/>',
        'lock'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'warning' => '<path d="M12 3 2 21h20zM12 10v5M12 18h.01"/>',
    ][$icon];
    // کد HTML صفحه؛ جزئیات فنی فقط وقتی داده شود نمایش می‌یابد
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . $h($title) . ' | Shokofeh</title><link rel="stylesheet" href="' . $h(url('assets/css/app.css')) . '"></head>'
        . '<body class="error-page"><main class="glass-card error-card">'
        . '<svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" aria-hidden="true">' . $art . '</svg>'
        . '<p class="error-code">' . $code . '</p><h1>' . $h($title) . '</h1><p>' . $h($message) . '</p>'
        . ($detail !== '' ? '<pre>' . $h($detail) . '</pre>' : '')
        . '<a class="btn btn-primary" href="' . $h(url('index.php')) . '">Back to home</a></main></body></html>';
}

// گرفتن هر خطای مدیریت‌نشده: ثبت در لاگ و نمایش صفحه‌ی مناسب
function handle_exception(Throwable $e): void
{
    log_error($e);
    // دور ریختن خروجی نیمه‌کاره
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    // جزئیات فنی فقط در حالت دیباگ نشان داده می‌شود
    $debug = (bool) cfg('app.debug');
    // درخواست‌های API به جای HTML پاسخ JSON می‌گیرند
    if (is_ajax_request()) {
        api_error($debug ? $e->getMessage() : 'Server error. Please try again.', 500);
    }
    echo error_page_html(500, 'Something went wrong', 'We could not complete your request. Please try again in a moment.',
        $debug ? get_class($e) . ': ' . $e->getMessage() . "\n\n" . $e->getTraceAsString() : '');
    exit;
}
