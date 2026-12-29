<?php
declare(strict_types=1);

// گرفتن (یا ساختن) توکن مخفی ضدجعل برای این نشست
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// فیلد مخفی فرم که توکن را با خود می‌برد
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// مقایسه‌ی امن توکن ارسالی با توکن نشست
function csrf_valid(?string $token): bool
{
    return is_string($token) && $token !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/**
 * در ابتدای هر پردازش POST صدا زده شود.
 * توکن قدیمی (تب قدیمی یا نشست منقضی) کاربر را با فرم تازه به همان صفحه برمی‌گرداند.
 */
// رد کردن درخواست‌های POST که توکن معتبر ندارند
function csrf_verify(): void
{
    // توکن ممکن است از فرم یا از هدر HTTP بیاید
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (csrf_valid(is_string($token) ? $token : '')) {
        return;
    }
    // درخواست‌های API خطای JSON همراه توکن تازه می‌گیرند
    if (is_ajax_request()) {
        api_error('This page was open for too long. Please try again.', 403, ['csrf' => csrf_token()]);
    }
    // فرم‌های معمولی با پیام هشدار دوباره بارگذاری می‌شوند
    flash('warning', 'This page was open for too long, so nothing was changed. Please try again.');
    redirect(current_path());
}
