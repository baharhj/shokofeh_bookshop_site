<?php
declare(strict_types=1);

/* تنظیمات فروشگاه، منو، بنرها و صفحه‌های ثابت که از پنل مدیر ویرایش می‌شوند. */

/** کلید => [عنوان، نوع، پیش‌فرض (null = از config.shop.<key>)، حداقل، حداکثر] */
// فهرست تنظیمات قابل ویرایش فروشگاه: عنوان، نوع، پیش‌فرض و محدوده
function setting_defs(): array
{
    return [
        'store_name'       => ['Store name', 'text', 'Shokofeh', 2, 60],
        'store_tagline'    => ['Short description (footer and search engines)', 'textarea', 'An online bookstore for fantasy, science fiction, dystopian and young adult readers.', 0, 300],
        'store_email'      => ['Contact email', 'email', 'info@shokofeh.com', 0, 190],
        'store_phone'      => ['Contact phone', 'text', '+98 51 12345678', 0, 30],
        'store_address'    => ['Address', 'text', 'Mashhad, Iran', 0, 200],
        'instagram_url'    => ['Instagram link (https://…)', 'url', '', 0, 200],
        'telegram_url'     => ['Telegram link (https://…)', 'url', '', 0, 200],
        'announcement'     => ['Announcement bar (empty = hidden)', 'text', '', 0, 160],
        'currency_symbol'  => ['Currency symbol', 'text', null, 1, 6],
        'tax_rate'         => ['Tax rate (0.09 = 9%)', 'number', null, 0, 1],
        'shipping_cost'    => ['Flat shipping cost', 'number', null, 0, 100000],
        'per_page'         => ['Books per page', 'int', null, 3, 48],
        'max_qty_per_item' => ['Maximum copies per book in one order', 'int', null, 1, 100],
        'home_sections'    => ['Home page sections', 'sections', 'featured,bestselling,newest,popular,deals', 0, 100],
    ];
}

// خواندن همه‌ی تنظیمات ذخیره‌شده (در هر درخواست یک بار)
function settings_all(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db_all('SELECT SettingKey, SettingValue FROM Settings') as $r) {
            $cache[$r['SettingKey']] = $r['SettingValue'];
        }
    }
    return $cache;
}

// مقدار یک تنظیم، یا پیش‌فرض آن
function setting(string $key): string
{
    $all = settings_all();
    if (isset($all[$key])) {
        return $all[$key];
    }
    $def = setting_defs()[$key][2] ?? null;   // مقدار null = از config.shop گرفته شود
    return (string) ($def ?? cfg('shop.' . $key, ''));
}

/** خروجی @return array<string,string> خطاهای اعتبارسنجی */
// اعتبارسنجی و ذخیره‌ی فرم تنظیمات
function settings_save(array $in, array $keys = []): array
{
    $err = [];
    $clean = [];
    $defs = setting_defs();
    if ($keys) {
        $defs = array_intersect_key($defs, array_flip($keys));
    }
    foreach ($defs as $key => [$label, $type, , $min, $max]) {
        // بخش‌های صفحه‌ی اصلی: نگه داشتن انتخاب‌شده‌ها به همان ترتیب
        if ($type === 'sections') {
            $picked = array_values(array_intersect((array) ($in[$key] ?? []), array_keys(home_section_types())));
            $order = (array) ($in['section_order'] ?? []);
            usort($picked, fn($a, $b) => (int) ($order[$a] ?? 0) <=> (int) ($order[$b] ?? 0));
            // عددها باید در محدوده‌ی مجاز باشند
            $clean[$key] = implode(',', $picked);
            continue;
        }
        $v = is_string($in[$key] ?? null) ? trim($in[$key]) : '';
        if (in_array($type, ['number', 'int'], true)) {
            if (!is_numeric($v) || (float) $v < $min || (float) $v > $max || ($type === 'int' && !ctype_digit($v))) {
                $err[$key] = "$label must be a number between $min and $max.";
            }
        // بررسی طول متن، ایمیل و لینک https
        } elseif (!v_len($v, (int) $min, (int) $max)) {
            $err[$key] = "$label must be $min-$max characters.";
        } elseif ($type === 'email' && $v !== '' && !v_email($v)) {
            $err[$key] = 'Enter a valid email address.';
        } elseif ($type === 'url' && $v !== '' && !preg_match('#^https://[^\s"<>]+$#i', $v)) {
            $err[$key] = 'The link must start with https://';
        }
        $clean[$key] = $v;
    }
    // فقط وقتی خطایی نیست ذخیره شود
    if (!$err) {
        db_transaction(function () use ($clean) {
            foreach ($clean as $k => $v) {
                db_exec('INSERT INTO Settings (SettingKey, SettingValue) VALUES (?, ?) ON DUPLICATE KEY UPDATE SettingValue = VALUES(SettingValue)', [$k, $v]);
            }
        });
        settings_all(true);
    }
    return $err;
}

// انواع بخش‌هایی که می‌توانند در صفحه‌ی اصلی باشند
function home_section_types(): array
{
    return ['bestselling' => 'Best selling books', 'newest' => 'New arrivals', 'popular' => 'Readers’ favourites', 'viewed' => 'Most viewed', 'featured' => 'Featured books', 'deals' => 'Books on sale'];
}

// بنرهای فعال یک جایگاه
function banners_active(string $placement): array
{
    return db_all('SELECT * FROM Banners WHERE Placement = ? AND IsActive = 1 ORDER BY SortOrder, BannerId', [$placement]);
}

// لینک‌های فعال منو
function menu_items(): array
{
    static $cache = null;
    return $cache ??= db_all('SELECT Label, Url FROM MenuItems WHERE IsActive = 1 ORDER BY SortOrder, MenuItemId');
}

/** لینک منو و بنر: صفحه‌ای از همین سایت یا آدرس کامل https:// */
// لینک باید صفحه‌ی همین سایت یا آدرس https باشد
function link_valid(string $u): bool
{
    return preg_match('#^https://[^\s"<>]+$#i', $u) === 1 || safe_next($u, '') !== '';
}

// تبدیل لینک ذخیره‌شده به آدرس واقعی
function link_url(string $u): string
{
    return preg_match('#^https://#i', $u) ? $u : url(safe_next($u, 'index.php'));
}

// خواندن یک صفحه‌ی متنی قابل ویرایش
function page_get(string $slug): array
{
    return db_one('SELECT * FROM Pages WHERE Slug = ?', [$slug]) ?? ['Slug' => $slug, 'Title' => ucfirst($slug), 'Intro' => '', 'Body' => ''];
}

/** نشانه‌گذاری ساده و امن متن صفحه: "## تیتر"، "- مورد فهرست" و خط خالی = پاراگراف جدید */
// تبدیل متن ساده‌ی صفحه به HTML امن
function page_body_html(string $text): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', str_replace("\r", '', trim($text))) as $block) {
        $lines = explode("\n", trim($block));
        if (str_starts_with($lines[0], '## ')) {
            $html .= '<h2>' . e(substr(array_shift($lines), 3)) . '</h2>';
        }
        if (!$lines) {
            continue;
        }
        if (str_starts_with($lines[0], '- ')) {
            $html .= '<ul>' . implode('', array_map(fn($l) => '<li>' . e(ltrim($l, '- ')) . '</li>', $lines)) . '</ul>';
        } else {
            $html .= '<p>' . implode('<br>', array_map('e', $lines)) . '</p>';
        }
    }
    return $html;
}
