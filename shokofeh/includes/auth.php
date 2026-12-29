<?php
declare(strict_types=1);

/* =====================================================================
   ورود، نقش‌ها، ثبت‌نام و بازیابی رمز
   ===================================================================== */

// تنظیمات قفل ورود و نام کوکی «مرا به خاطر بسپار»
const MAX_LOGIN_FAILURES = 5;
const LOCK_MINUTES       = 15;
const REMEMBER_COOKIE    = 'SHOKOFEH_REMEMBER';

/** اطلاعات تازه‌ی کاربر واردشده (همراه نام نقش و شناسه‌ی فروشنده) یا null */
// کاربر واردشده (در هر درخواست یک بار خوانده و نگه داشته می‌شود)
function current_user(bool $refresh = false): ?array
{
    static $cache = false;
    if ($refresh) {
        $cache = false;
    }
    if ($cache !== false) {
        return $cache;
    }
    // اگر شناسه‌ی کاربر در نشست نباشد یعنی مهمان است
    $uid = (int) ($_SESSION['uid'] ?? 0);
    if ($uid <= 0) {
        return $cache = null;
    }
    // خواندن کاربر همراه نقش و اطلاعات فروشگاهش
    $row = db_one(
        'SELECT u.UserId, u.FirstName, u.LastName, u.Email, u.Phone, u.IsActive, u.AvatarPath, u.SessionVersion, r.RoleName, s.SellerId, s.ShopName
         FROM Users u
         JOIN UserRoles r ON r.RoleId = u.RoleId
         LEFT JOIN Sellers s ON s.UserId = u.UserId
         WHERE u.UserId = ?',
        [$uid]
    );
    // SessionVersion هنگام تغییر یا بازیابی رمز و غیرفعال کردن عوض می‌شود و همه‌ی نشست‌های دیگر تمام می‌شوند.
    // خروج کاربر اگر حسابش غیرفعال شده یا رمزش جای دیگری عوض شده
    if (!$row || !(int) $row['IsActive'] || (int) $row['SessionVersion'] !== (int) ($_SESSION['sv'] ?? 0)) {
        unset($_SESSION['uid'], $_SESSION['sv']);
        return $cache = null;
    }
    // تبدیل شناسه‌ها به عدد و ساختن نام کامل
    $row['UserId']   = (int) $row['UserId'];
    $row['SellerId'] = $row['SellerId'] !== null ? (int) $row['SellerId'] : null;
    $row['FullName'] = trim($row['FirstName'] . ' ' . $row['LastName']);
    return $cache = $row;
}

// آیا کسی وارد شده است؟
function is_logged_in(): bool
{
    return current_user() !== null;
}

// آیا کاربر مدیر است؟
function is_admin(): bool
{
    return (current_user()['RoleName'] ?? null) === 'admin';
}

/** مهمان و مشتری می‌توانند از سبد استفاده کنند؛ فروشنده و مدیر نه. */
// فقط مهمان و مشتری می‌توانند خرید کنند
function may_shop(): bool
{
    return in_array(current_user()['RoleName'] ?? 'customer', ['customer'], true);
}

function user_role(): ?string
{
    // نام نقش کاربر فعلی
    return current_user()['RoleName'] ?? null;
}

function is_customer(): bool
{
    // آیا کاربر مشتری است؟
    return user_role() === 'customer';
}

function is_seller(): bool
{
    // آیا کاربر فروشنده است؟
    return user_role() === 'seller';
}

// محافظت از صفحه: مهمان به صفحه‌ی ورود فرستاده می‌شود
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (is_ajax_request()) {
            api_error('Please log in first.', 401, ['login_required' => true]);
        }
        flash('warning', 'Please log in to continue.');
        redirect('login.php?next=' . rawurlencode(current_path()));
    }
    header('Cache-Control: no-store');          // صفحه‌های خصوصی نباید با دکمه‌ی Back دوباره نمایش داده شوند
    return $u;
}

/** فقط کاربرانی با نقش مشخص ادامه می‌دهند؛ بقیه 403 می‌گیرند (یا به ورود می‌روند). */
// محافظت از صفحه فقط برای یک نقش
function require_role(string $role): array
{
    $u = require_login();
    if ($u['RoleName'] !== $role) {
        if (is_ajax_request()) {
            api_error('You do not have permission for this action.', 403);
        }
        render_error_page(403, 'Access denied', 'Your account type does not have access to this area.');
    }
    return $u;
}

// نمایش صفحه‌ی خطا با کد مشخص و توقف
function render_error_page(int $code, string $title, string $message): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($code);
    echo error_page_html($code, $title, $message);
    exit;
}

// صفحه‌ی اصلی پنل هر نقش
function home_for_role(?string $role): string
{
    return ['admin' => 'admin/index.php', 'seller' => 'seller/index.php', 'customer' => 'customer/index.php'][$role] ?? 'index.php';
}

/** مقصد بعد از ورود: صفحه‌ی درخواستی، مگر اینکه برای نقش دیگری باشد. */
// مقصد بعد از ورود، بدون رفتن به صفحه‌های نقش دیگر
function destination_after_login(string $next, ?string $role): string
{
    $next = safe_next($next, '');
    $file = substr($next, 0, strcspn($next, '?#'));
    if ($next === '' || in_array($file, ['login.php', 'register.php', 'logout.php', 'forgot-password.php', 'reset-password.php', 'index.php'], true)
        || str_starts_with($file, 'api/')
        || (preg_match('#^(admin|seller|customer)/#', $file, $m) && $m[1] !== $role)
        || (in_array($file, ['checkout.php', 'order-success.php'], true) && $role !== 'customer')) {
        return home_for_role($role);
    }
    return $next;
}

/**
 * بررسی مشخصات ورود. خروجی: [ردیف کاربر|null, خطا|null]
 * بعد از ۵ رمز اشتباه حساب ۱۵ دقیقه قفل می‌شود.
 */
// بررسی ایمیل و رمز همراه محافظت در برابر حدس زدن رمز
function authenticate(string $email, string $password): array
{
    $generic = 'Email or password is incorrect.';
    // محدود کردن تلاش‌ها از یک آدرس IP
    if (!rate_limit('login', client_ip(), 30, 900)) {
        return [null, 'Too many login attempts from your network. Please try again in a few minutes.'];
    }
    $u = db_one('SELECT UserId, PasswordHash, IsActive, FailedLoginCount, LockedUntil FROM Users WHERE Email = ?', [$email]);
    // ایمیل ناشناس: باز هم رمز بررسی می‌شود تا از زمان پاسخ چیزی لو نرود
    if (!$u) {
        password_verify($password, '$2y$10$usesomesillystringforsalt1234567890abcdefghijklmnopq'); // یکسان کردن زمان پاسخ
        return [null, $generic];
    }
    // حسابی که موقتا قفل شده
    if ($u['LockedUntil'] && strtotime((string) $u['LockedUntil']) > time()) {
        return [null, 'Too many failed attempts. Please try again in a few minutes.'];
    }
    // رمز اشتباه: شمرده می‌شود و بعد از چند بار حساب قفل می‌شود
    if (!password_verify($password, (string) $u['PasswordHash'])) {
        $fails = (int) $u['FailedLoginCount'] + 1;
        if ($fails >= MAX_LOGIN_FAILURES) {
            db_exec('UPDATE Users SET FailedLoginCount = 0, LockedUntil = ? WHERE UserId = ?', [date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60), (int) $u['UserId']]);
        } else {
            db_exec('UPDATE Users SET FailedLoginCount = ? WHERE UserId = ?', [$fails, (int) $u['UserId']]);
        }
        return [null, $generic];
    }
    // حساب غیرفعال
    if (!(int) $u['IsActive']) {
        return [null, 'This account is disabled. Please contact the store.'];
    }
    // در صورت نیاز، هش قدیمی رمز به‌روز می‌شود
    if (password_needs_rehash((string) $u['PasswordHash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE Users SET PasswordHash = ? WHERE UserId = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $u['UserId']]);
    }
    // ورود موفق: صفر کردن شمارنده و ثبت زمان ورود
    db_exec('UPDATE Users SET FailedLoginCount = 0, LockedUntil = NULL, LastLoginAt = NOW() WHERE UserId = ?', [(int) $u['UserId']]);
    return [$u, null];
}

/** مشترک بین login.php و api/auth.php. خروجی @return array{0:?string,1:?string} یعنی [خطا، نقش] */
// اعتبارسنجی فرم ورود و وارد کردن کاربر
function attempt_login(array $in): array
{
    $email = is_string($in['email'] ?? null) ? strtolower(trim($in['email'])) : '';
    $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
    if (!v_email($email) || $pass === '' || strlen($pass) > 1000) {
        return ['Please enter your email and password.', null];
    }
    [$u, $error] = authenticate($email, $pass);
    if (!$u) {
        return [$error, null];
    }
    login_user((int) $u['UserId'], !empty($in['remember']));
    flash('success', 'Welcome back!');
    return [null, user_role()];
}

// شروع نشست واردشده برای کاربر
function login_user(int $userId, bool $remember = false): void
{
    // نگه داشتن سبد خرید مهمان قبل از بازسازی نشست
    $guestCart = $_SESSION['cart'] ?? [];
    // شناسه‌ی نشست جدید و داده‌ی تازه
    session_regenerate_id(true);                // جلوگیری از session fixation
    $_SESSION = ['uid' => $userId, 'cart' => $guestCart, 'flash' => $_SESSION['flash'] ?? [], 'last_seen' => time(),
        'sv' => (int) db_val('SELECT SessionVersion FROM Users WHERE UserId = ?', [$userId])];
    current_user(true);                         // پاسخ «وارد نشده» که قبلا در همین درخواست ذخیره شده فراموش شود
    // جایگزینی توکن قبلی «مرا به خاطر بسپار»
    forget_remember_cookie();
    if ($remember) {
        remember_issue($userId);
    }
    // مشکل در انتقال سبد مهمان نباید ورود موفق را خراب کند.
    // انتقال سبد مهمان به سبد ذخیره‌شده‌ی کاربر
    try {
        db_transaction(fn() => cart_merge_guest_into_user($userId));
    } catch (Throwable $e) {
        log_error($e);
        flash('warning', 'You are logged in, but some cart items could not be restored.');
    }
}

/* ---------- «مرا به خاطر بسپار»: انتخابگر تصادفی و رمز مخفی؛ فقط SHA-256 رمز ذخیره می‌شود ---------- */

// ساختن یا حذف کوکی «مرا به خاطر بسپار»
function remember_cookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => base_url() . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
}

// ساخت توکن جدید؛ فقط هش آن ذخیره می‌شود
function remember_issue(int $userId, ?string $expiresAt = null): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = $expiresAt ? (int) strtotime($expiresAt) : time() + 86400 * (int) cfg('session.remember_days', 30);
    db_exec('DELETE FROM RememberTokens WHERE ExpiresAt < NOW()');
    db_exec('INSERT INTO RememberTokens (UserId, Selector, ValidatorHash, ExpiresAt) VALUES (?, ?, ?, ?)',
        [$userId, $selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expires)]);
    remember_cookie($selector . ':' . $validator, $expires);
    $_COOKIE[REMEMBER_COOKIE] = $selector . ':' . $validator;
}

// حذف توکن و کوکی فعلی
function forget_remember_cookie(): void
{
    $raw = (string) ($_COOKIE[REMEMBER_COOKIE] ?? '');
    if ($raw !== '') {
        db_exec('DELETE FROM RememberTokens WHERE Selector = ?', [substr($raw, 0, 24)]);
        remember_cookie('', 1);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

/** ورود دوباره با کوکی معتبر؛ توکن بعد از هر استفاده عوض می‌شود. */
// ورود خودکار با کوکی «مرا به خاطر بسپار»
function remember_restore(): void
{
    $raw = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!empty($_SESSION['uid']) || !is_string($raw) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) {
        return;
    }
    // پیدا کردن توکن معتبر و مقایسه‌ی بخش مخفی آن
    $t = db_one('SELECT t.TokenId, t.UserId, t.ValidatorHash, t.ExpiresAt, u.SessionVersion FROM RememberTokens t
                 JOIN Users u ON u.UserId = t.UserId WHERE t.Selector = ? AND t.ExpiresAt > NOW() AND u.IsActive = 1', [$m[1]]);
    if (!$t || !hash_equals($t['ValidatorHash'], hash('sha256', $m[2]))) {
        remember_cookie('', 1);                  // توکن ناشناس، منقضی یا قبلا عوض‌شده
        return;
    }
    // تعویض توکن: فقط درخواستی که ردیف را حذف می‌کند توکن جدید می‌سازد (درخواست‌های هم‌زمان مشکلی ندارند).
    // هر توکن یک بار مصرف است و بعد توکن تازه صادر می‌شود
    if (db_exec('DELETE FROM RememberTokens WHERE TokenId = ?', [$t['TokenId']]) === 1) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $t['UserId'];
        $_SESSION['sv'] = (int) $t['SessionVersion'];
        remember_issue((int) $t['UserId'], (string) $t['ExpiresAt']);   // تاریخ انقضای اصلی جابه‌جا نمی‌شود
        current_user(true);
    }
}

/** پایان همه‌ی نشست‌ها و توکن‌های دیگر کاربر (تغییر رمز، غیرفعال کردن، حذف) */
// پایان دادن به همه‌ی نشست‌های دیگر کاربر
function revoke_sessions(int $userId): void
{
    db_exec('UPDATE Users SET SessionVersion = SessionVersion + 1 WHERE UserId = ?', [$userId]);
    db_exec('DELETE FROM RememberTokens WHERE UserId = ?', [$userId]);
    if ((int) ($_SESSION['uid'] ?? 0) === $userId) {
        session_regenerate_id(true);
        $_SESSION['sv'] = (int) db_val('SELECT SessionVersion FROM Users WHERE UserId = ?', [$userId]);
        current_user(true);
    }
}

// خروج کامل از حساب
function logout_user(): void
{
    forget_remember_cookie();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => 1, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
}

/**
 * بستن حساب مشتری به درخواست خودش. سفارش‌ها سند حسابداری‌اند و می‌مانند،
 * ولی همه‌ی اطلاعات شخصی حساب پاک می‌شود. خروجی @return string|null پیام خطا
 */
// حذف حساب توسط خود مشتری
function delete_account(array $user, string $password): ?string
{
    // فقط مشتری؛ رمز لازم است و نباید سفارش باز داشته باشد
    if ($user['RoleName'] !== 'customer') {
        return 'Seller and admin accounts are closed by the store administrator.';
    }
    $uid = $user['UserId'];
    if (!password_verify($password, (string) db_val('SELECT PasswordHash FROM Users WHERE UserId = ?', [$uid]))) {
        return 'Your password is incorrect.';
    }
    if (db_val("SELECT 1 FROM Orders WHERE UserId = ? AND Status NOT IN ('delivered','cancelled') LIMIT 1", [$uid])) {
        return 'You still have orders in progress. Wait for delivery or cancel them first.';
    }
    $avatar = $user['AvatarPath'];
    // پاک کردن اطلاعات شخصی و ناشناس کردن کاربر (سفارش‌ها می‌مانند)
    db_transaction(function () use ($uid) {
        foreach (['Addresses', 'Carts', 'Wishlists', 'Notifications', 'PasswordResets', 'RememberTokens', 'Reviews'] as $table) {
            db_exec("DELETE FROM $table WHERE UserId = ?", [$uid]);
        }
        db_exec('DELETE FROM Messages WHERE UserId = ?', [$uid]);
        db_exec("UPDATE Users SET FirstName = 'Deleted', LastName = 'User', Email = ?, Phone = NULL, AvatarPath = NULL, PasswordHash = ?,
                 IsActive = 0, SessionVersion = SessionVersion + 1, UpdatedAt = NOW() WHERE UserId = ?",
            ['deleted-' . $uid . '@invalid.local', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $uid]);
    });
    delete_uploaded_image($avatar);
    return null;
}

/**
 * ساخت حساب مشتری یا فروشنده.
 * @return array{0:?int,1:array<string,string>}  [شناسه‌ی کاربر جدید | null، خطاهای فیلدها]
 */
// ثبت‌نام مشتری یا فروشنده‌ی جدید
function register_user(array $in, string $role): array
{
    // خواندن و تمیز کردن فیلدهای ارسالی
    $err = [];
    $in = array_map(fn($v) => is_scalar($v) ? (string) $v : '', $in);
    $first = trim($in['first_name'] ?? '');
    $last  = trim($in['last_name'] ?? '');
    $email = strtolower(trim($in['email'] ?? ''));
    $phone = trim($in['phone'] ?? '');
    $pass  = (string) ($in['password'] ?? '');
    $pass2 = (string) ($in['password_confirm'] ?? '');

    // اعتبارسنجی هر فیلد
    if (!v_len($first, 2, 60)) $err['first_name'] = 'First name must be 2-60 characters.';
    if (!v_len($last, 2, 60))  $err['last_name']  = 'Last name must be 2-60 characters.';
    if (!v_email($email))      $err['email']      = 'Please enter a valid email address.';
    if ($phone !== '' && !v_phone($phone)) $err['phone'] = 'Please enter a valid phone number.';
    if ($role === 'seller' && $phone === '') $err['phone'] = 'Sellers must provide a phone number.';
    if (($m = v_password($pass)) !== null) $err['password'] = $m;
    elseif ($pass !== $pass2) $err['password_confirm'] = 'Passwords do not match.';
    if (empty($in['terms'])) $err['terms'] = 'You must accept the Terms & Conditions.';

    // فروشنده باید نام فروشگاه هم وارد کند
    $shop = trim($in['shop_name'] ?? '');
    if ($role === 'seller' && !v_len($shop, 2, 120)) $err['shop_name'] = 'Shop name must be 2-120 characters.';

    // ایمیل نباید قبلا استفاده شده باشد
    if (!$err && db_val('SELECT 1 FROM Users WHERE Email = ?', [$email])) {
        $err['email'] = 'An account with this email already exists.';
    }
    if ($err) {
        return [null, $err];
    }

    // ساخت کاربر و رکوردهای وابسته در یک تراکنش
    try {
        $uid = db_transaction(function () use ($first, $last, $email, $phone, $pass, $role, $shop) {
            $roleId = $role === 'seller' ? 2 : 1;
            $uid = db_insert(
                'INSERT INTO Users (RoleId, FirstName, LastName, Email, Phone, PasswordHash)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$roleId, $first, $last, $email, $phone !== '' ? $phone : null, password_hash($pass, PASSWORD_DEFAULT)]
            );
            if ($role === 'seller') {
                db_exec('INSERT INTO Sellers (UserId, ShopName, ContactEmail, ContactPhone) VALUES (?, ?, ?, ?)',
                    [$uid, $shop, $email, $phone !== '' ? $phone : null]);
            } else {
                db_exec('INSERT INTO Carts (UserId) VALUES (?)', [$uid]);
                db_exec('INSERT INTO Wishlists (UserId) VALUES (?)', [$uid]);
            }
            db_exec('INSERT INTO Notifications (UserId, Title, Body) VALUES (?, ?, ?)',
                [$uid, 'Welcome to Shokofeh', 'Your account is ready. Happy ' . ($role === 'seller' ? 'selling!' : 'reading!')]);
            return $uid;
        });
    // حالت ثبت‌نام هم‌زمان دو نفر با یک ایمیل
    } catch (PDOException $e) {
        // تداخل هم‌زمان روی ایندکس یکتای ایمیل (خطای 2601/2627)
        if (str_contains($e->getMessage(), 'UQ_Users_Email') || str_contains($e->getMessage(), 'duplicate')) {
            return [null, ['email' => 'An account with this email already exists.']];
        }
        throw $e;
    }
    return [$uid, []];
}

// افزودن اعلان داخل سایت برای کاربر
function notify(int $userId, string $title, ?string $body = null, ?string $link = null): void
{
    db_exec('INSERT INTO Notifications (UserId, Title, Body, Link) VALUES (?, ?, ?, ?)', [$userId, $title, $body, $link]);
}

/* ---------- تغییر و بازیابی رمز ---------- */

/** خروجی @return string|null پیام خطا، یا null در صورت موفقیت */
// تغییر رمز بعد از بررسی رمز فعلی
function change_password(int $userId, string $current, string $new, string $confirm): ?string
{
    $hash = db_val('SELECT PasswordHash FROM Users WHERE UserId = ?', [$userId]);
    if (!$hash || !password_verify($current, (string) $hash)) {
        return 'Your current password is incorrect.';
    }
    if (($m = v_password($new)) !== null) return $m;
    if ($new !== $confirm) return 'New passwords do not match.';
    db_exec('UPDATE Users SET PasswordHash = ?, UpdatedAt = NOW() WHERE UserId = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
    revoke_sessions($userId);                    // دستگاه‌های دیگر باید دوباره وارد شوند
    return null;
}

/** ساخت لینک بازیابی. لینک برگردانده (و ایمیل یا ثبت) می‌شود. رفتار برای درخواست‌کننده همیشه یکسان است. */
// ساخت لینک بازیابی رمز با اعتبار یک ساعت و ارسال آن با ایمیل
function start_password_reset(string $email): ?string
{
    $u = db_one('SELECT UserId, FirstName FROM Users WHERE Email = ? AND IsActive = 1', [strtolower($email)]);
    if (!$u) {
        return null;
    }
    // فقط هش توکن بازیابی ذخیره می‌شود
    $token = bin2hex(random_bytes(32));
    db_exec('DELETE FROM PasswordResets WHERE UserId = ? OR ExpiresAt < NOW()', [(int) $u['UserId']]);
    db_exec('INSERT INTO PasswordResets (UserId, TokenHash, ExpiresAt) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))',
        [(int) $u['UserId'], hash('sha256', $token)]);
    $link = absolute_url('reset-password.php?token=' . $token);
    send_mail(strtolower($email), 'Reset your password',
        "Hello {$u['FirstName']},\n\nUse this link within 60 minutes to choose a new password:\n$link\n\nIf you did not ask for this, ignore this message.");
    return $link;
}

/** آدرس کامل لینک ایمیل. از app.url استفاده می‌شود تا هدر جعلی Host لینک را منحرف نکند. */
// آدرس کامل برای لینک داخل ایمیل
function absolute_url(string $path): string
{
    $configured = rtrim((string) cfg('app.url', ''), '/');
    if ($configured !== '') {
        return $configured . substr(url($path), strlen(base_url()));
    }
    // بدون app.url به نام میزبان ناشناس اعتماد نمی‌شود
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host)) {
        log_error('app.url is not set in config.local.php; links in emails point to the server name only.');
        $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
    }
    return (is_https() ? 'https' : 'http') . '://' . $host . url($path);
}

// این توکن معتبر بازیابی متعلق به کدام کاربر است؟
function reset_token_user(string $token): ?int
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $row = db_one('SELECT UserId FROM PasswordResets WHERE TokenHash = ? AND UsedAt IS NULL AND ExpiresAt > NOW()', [hash('sha256', $token)]);
    return $row ? (int) $row['UserId'] : null;
}

// ثبت رمز جدید، باطل کردن توکن و خروج دستگاه‌های دیگر
function finish_password_reset(string $token, string $new): void
{
    $uid = reset_token_user($token);
    if ($uid === null) {
        throw new RuntimeException('Invalid or expired reset link.');
    }
    db_transaction(function () use ($uid, $new, $token) {
        db_exec('UPDATE Users SET PasswordHash = ?, FailedLoginCount = 0, LockedUntil = NULL, UpdatedAt = NOW() WHERE UserId = ?',
            [password_hash($new, PASSWORD_DEFAULT), $uid]);
        db_exec('UPDATE PasswordResets SET UsedAt = NOW() WHERE TokenHash = ?', [hash('sha256', $token)]);
        revoke_sessions($uid);
    });
}
