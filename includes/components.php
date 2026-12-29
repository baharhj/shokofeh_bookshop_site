<?php
declare(strict_types=1);

/* =====================================================================
   تکه‌های نمایشی قابل استفاده‌ی مجدد (کارت کتاب، ستاره‌ها، فرم‌های ورود، چیدمان پنل)
   ===================================================================== */

// آیکون‌های امتیاز پنج‌ستاره
function stars_html(float $rating, string $class = 'stars'): string
{
    $html = '<div class="' . e($class) . '" title="' . number_format($rating, 1) . ' / 5">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) {
            $html .= '<i class="bi bi-star-fill"></i>';
        } elseif ($i - $rating <= 0.5) {
            $html .= '<i class="bi bi-star-half"></i>';
        } else {
            $html .= '<i class="bi bi-star"></i>';
        }
    }
    return $html . '</div>';
}

// قیمت، و هنگام تخفیف قیمت قبلی خط‌خورده
function price_html(array $p, string $tag = 'h4'): string
{
    if ($p['HasDiscount']) {
        return '<' . $tag . ' class="price"><del class="text-muted fs-6 me-2">' . e(money($p['Price'])) . '</del>' . e(money($p['EffectivePrice'])) . '</' . $tag . '>';
    }
    return '<' . $tag . ' class="price">' . e(money($p['EffectivePrice'])) . '</' . $tag . '>';
}

/** ویژگی‌های data-* که پنجره‌ی نمای سریع (assets/js/app.js) می‌خواند */
// مشخصات کتاب که به پنجره‌ی نمای سریع داده می‌شود
function book_data_attrs(array $p): string
{
    $stock = stock_info($p);
    return ' data-id="' . $p['ProductId'] . '"'
        . ' data-title="' . e($p['Title']) . '"'
        . ' data-category="' . e($p['CategoryName']) . '"'
        . ' data-author="' . e($p['Author']) . '"'
        . ' data-publisher="' . e($p['Publisher'] ?? '—') . '"'
        . ' data-pages="' . e($p['Pages'] ?? '—') . '"'
        . ' data-language="' . e($p['Language']) . '"'
        . ' data-rating="' . e(number_format($p['AvgRating'], 1)) . '"'
        . ' data-stock="' . e($stock['label']) . '"'
        . ' data-stock-class="' . e($stock['badge']) . '"'
        . ' data-in-stock="' . ($p['Stock'] > 0 ? '1' : '0') . '"'
        . ' data-price="' . e(money($p['EffectivePrice'])) . '"'
        . ' data-image="' . e(image_url($p['ImagePath'])) . '"'
        . ' data-details="' . e(url('product-details.php?id=' . $p['ProductId'])) . '"'
        . ' data-description="' . e($p['Description'] ?? '') . '"';
}

/** کارت کتاب در صفحه‌ی اصلی، فهرست محصولات و کتاب‌های مرتبط */
// کارت کتاب در فهرست‌ها
function book_card(array $p, bool $wrap = true, string $colClass = 'col-6 col-md-4'): string
{
    $stock   = stock_info($p);
    $liked   = in_array($p['ProductId'], wishlist_ids(), true);
    $details = url('product-details.php?id=' . $p['ProductId']);

    $h = $wrap ? '<div class="' . e($colClass) . '">' : '';
    $h .= '<article class="book-card"' . book_data_attrs($p) . '>';
    // برچسب تخفیف
    if ($p['HasDiscount']) {
        $h .= '<span class="badge bg-primary flag">Sale</span>';
    }
    // جلد، عنوان، نویسنده، امتیاز، قیمت و موجودی
    $h .= '<a class="book-cover" href="' . e($details) . '"><img src="' . e(image_url($p['ImagePath'])) . '" alt="' . e('Cover of ' . $p['Title']) . '" loading="lazy" width="300" height="400"></a>';
    $h .= '<h3><a href="' . e($details) . '">' . e($p['Title']) . '</a></h3>';
    $h .= '<p class="author">' . e($p['Author']) . '</p>';
    $h .= $p['ReviewCount'] > 0 ? stars_html($p['AvgRating']) : '<small class="text-secondary">No reviews yet</small>';
    $h .= price_html($p, 'p');
    $h .= '<p class="stock ' . e($stock['class']) . '">' . e($stock['label']) . '</p>';
    // دکمه‌های نمای سریع، علاقه‌مندی و افزودن به سبد
    $h .= '<div class="book-actions">'
        . '<button type="button" class="btn btn-glass btn-icon quick-view-btn" data-bs-toggle="modal" data-bs-target="#productModal" aria-label="Quick view"><i class="bi bi-eye"></i></button>';
    if (may_shop()) {
        $h .= '<button type="button" class="btn btn-glass btn-icon wishlist-btn' . ($liked ? ' active' : '') . '" data-id="' . $p['ProductId'] . '" aria-label="Wishlist" aria-pressed="' . ($liked ? 'true' : 'false') . '"><i class="bi ' . ($liked ? 'bi-heart-fill' : 'bi-heart') . '"></i></button>'
            . '<button type="button" class="btn btn-primary add-to-cart-btn" data-id="' . $p['ProductId'] . '" aria-label="Add to cart"' . ($p['Stock'] <= 0 ? ' disabled' : '') . '><i class="bi bi-bag-plus"></i><span class="d-none d-xxl-inline"> Add</span></button>';
    }
    $h .= '</div></article>';
    return $h . ($wrap ? '</div>' : '');
}

// کادر دوستانه‌ی «چیزی اینجا نیست»
function empty_state(string $icon, string $title, string $text = '', string $link = '', string $linkText = ''): string
{
    return '<div class="empty-state"><i class="bi ' . e($icon) . '" aria-hidden="true"></i><h3 class="h5 mt-2">' . e($title) . '</h3>'
        . ($text !== '' ? '<p>' . e($text) . '</p>' : '')
        . ($link !== '' ? '<a class="btn btn-primary btn-sm" href="' . e(url($link)) . '">' . e($linkText) . '</a>' : '') . '</div>';
}

// آدرس عکس پروفایل، با پیش‌فرض
function avatar_url(?string $path): string
{
    return url($path ?: 'images/user.png');
}

// پیام خطا زیر فیلد فرم
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}

/**
 * یک فیلد فرم برچسب‌دار. آرایه‌ی ‎$o شامل: type, value, errors, col, attrs, help, options (برای select) و id
 */
// ساختن یک فیلد برچسب‌دار: input، select یا textarea
function form_field(string $name, string $label, array $o = []): string
{
    static $seq = 0;
    $type   = $o['type'] ?? 'text';
    $errors = $o['errors'] ?? [];
    $value  = $type === 'password' ? '' : (isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : (string) ($o['value'] ?? ''));
    $id     = $o['id'] ?? 'f' . (++$seq) . '_' . $name;
    $cls    = isset($errors[$name]) ? ' is-invalid' : '';
    $attrs  = ' id="' . e($id) . '" name="' . e($name) . '" ' . ($o['attrs'] ?? '');
    if ($type === 'textarea') {
        $input = '<textarea class="form-control' . $cls . '"' . $attrs . '>' . e($value) . '</textarea>';
    } elseif ($type === 'select') {
        $input = '<select class="form-select' . $cls . '"' . $attrs . '>';
        foreach ($o['options'] ?? [] as $k => $text) {
            $input .= '<option value="' . e($k) . '"' . ((string) $k === $value ? ' selected' : '') . '>' . e($text) . '</option>';
        }
        $input .= '</select>';
    } else {
        $input = '<input type="' . e($type) . '" class="form-control' . $cls . '"' . $attrs . ($type === 'file' ? '' : ' value="' . e($value) . '"') . '>';
    }
    return '<div class="' . e($o['col'] ?? 'col-12') . '"><label class="form-label" for="' . e($id) . '">' . e($label) . '</label>' . $input
        . (isset($o['help']) ? '<div class="form-text">' . e($o['help']) . '</div>' : '') . field_error($errors, $name) . '</div>';
}

// فرم ورود
function render_login_form(string $next = '', string $idp = 'lf'): void
{ ?>
    <form method="post" action="<?= e(url('login.php')) ?>" data-api="api/auth.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-status" role="alert"></div>
        <div class="row g-3">
            <?= form_field('email', 'Email', ['type' => 'email', 'id' => $idp . 'Email', 'attrs' => 'required autocomplete="username" maxlength="190"']) ?>
            <?= form_field('password', 'Password', ['type' => 'password', 'id' => $idp . 'Pass', 'attrs' => 'required autocomplete="current-password"']) ?>
        </div>
        <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" value="1" id="<?= e($idp) ?>Remember" <?= !empty($_POST['remember']) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($idp) ?>Remember">Remember me for <?= (int) cfg('session.remember_days', 30) ?> days</label></div>
            <a href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-100 mt-4" type="submit">Login</button>
    </form>
<?php }

// فرم ثبت‌نام خریدار و فروشنده
function render_register_form(array $errors = [], string $idp = 'rf'): void
{
    $type = ($_POST['account_type'] ?? '') === 'seller' ? 'seller' : 'customer'; ?>
    <form method="post" action="<?= e(url('register.php')) ?>" data-api="api/auth.php" class="row g-3" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="register">
        <div class="col-12 form-status" role="alert"></div>
        <fieldset class="col-12">
            <legend class="form-label fs-6">I want to</legend>
            <div class="btn-group w-100">
                <input type="radio" class="btn-check account-type" name="account_type" id="<?= e($idp) ?>TypeC" value="customer" <?= $type === 'customer' ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="<?= e($idp) ?>TypeC"><i class="bi bi-bag"></i> Buy books</label>
                <input type="radio" class="btn-check account-type" name="account_type" id="<?= e($idp) ?>TypeS" value="seller" <?= $type === 'seller' ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="<?= e($idp) ?>TypeS"><i class="bi bi-shop"></i> Sell books</label>
            </div>
        </fieldset>
        <?= form_field('first_name', 'First name', ['col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'First', 'attrs' => 'required maxlength="60" autocomplete="given-name"']) ?>
        <?= form_field('last_name', 'Last name', ['col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'Last', 'attrs' => 'required maxlength="60" autocomplete="family-name"']) ?>
        <?= form_field('email', 'Email', ['type' => 'email', 'col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'Mail', 'attrs' => 'required maxlength="190" autocomplete="email"']) ?>
        <?= form_field('phone', 'Phone number (required for sellers)', ['type' => 'tel', 'col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'Phone', 'attrs' => 'maxlength="25" autocomplete="tel"']) ?>
        <div class="col-12 seller-only<?= $type === 'seller' ? '' : ' d-none' ?>"><div class="row">
            <?= form_field('shop_name', 'Shop name', ['errors' => $errors, 'id' => $idp . 'Shop', 'attrs' => 'maxlength="120"']) ?>
        </div></div>
        <?= form_field('password', 'Password', ['type' => 'password', 'col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'Pw', 'help' => 'At least 8 characters, with a letter and a number.', 'attrs' => 'required minlength="8" maxlength="72" autocomplete="new-password"']) ?>
        <?= form_field('password_confirm', 'Confirm password', ['type' => 'password', 'col' => 'col-md-6', 'errors' => $errors, 'id' => $idp . 'Pw2', 'attrs' => 'required autocomplete="new-password"']) ?>
        <div class="col-12"><div class="form-check">
            <input class="form-check-input <?= isset($errors['terms']) ? 'is-invalid' : '' ?>" type="checkbox" name="terms" value="1" id="<?= e($idp) ?>Terms" <?= !empty($_POST['terms']) ? 'checked' : '' ?> required>
            <label class="form-check-label" for="<?= e($idp) ?>Terms">I accept the Terms &amp; Conditions</label>
            <?= field_error($errors, 'terms') ?>
        </div></div>
        <div class="col-12"><button class="btn btn-primary w-100" type="submit">Create account</button></div>
    </form>
<?php }

/* ---------- پنل‌های کاربری ---------- */

// گزینه‌های منوی هر پنل
function panel_menu(string $role): array
{
    if ($role === 'admin') {
        $items = ['index' => ['bi-speedometer2', 'Dashboard'], 'orders' => ['bi-bag', 'Orders'], 'transactions' => ['bi-credit-card', 'Transactions'],
            'reports' => ['bi-bar-chart', 'Reports'], 'products' => ['bi-book', 'Books'], 'categories' => ['bi-tags', 'Categories'],
            'coupons' => ['bi-percent', 'Discounts'], 'users' => ['bi-people', 'Users'], 'sellers' => ['bi-shop', 'Sellers'],
            'home' => ['bi-house-gear', 'Home page'], 'banners' => ['bi-images', 'Banners'], 'menu' => ['bi-menu-button-wide', 'Site menu'],
            'pages' => ['bi-file-text', 'Pages'], 'messages' => ['bi-envelope', 'Messages'], 'settings' => ['bi-gear', 'Settings'],
            'profile' => ['bi-person', 'My account']];
    } elseif ($role === 'seller') {
        $items = ['index' => ['bi-speedometer2', 'Dashboard'], 'products' => ['bi-book', 'Products'], 'inventory' => ['bi-box-seam', 'Inventory'],
            'orders' => ['bi-bag', 'Orders'], 'reports' => ['bi-bar-chart', 'Sales reports'], 'discounts' => ['bi-percent', 'Discounts'],
            'notifications' => ['bi-bell', 'Notifications'], 'profile' => ['bi-person-gear', 'Shop profile']];
    } else {
        $items = ['index' => ['bi-speedometer2', 'Dashboard'], 'orders' => ['bi-bag', 'My orders'], 'wishlist' => ['bi-heart', 'Wishlist'],
            'addresses' => ['bi-geo-alt', 'Addresses'], 'reviews' => ['bi-star', 'My reviews'], 'notifications' => ['bi-bell', 'Notifications'],
            'profile' => ['bi-person', 'Profile & settings']];
    }
    foreach ($items as $key => &$item) {
        $item[] = $role . '/' . $key . '.php';
    }
    return $items;
}

// شروع صفحه‌ی پنل: بررسی نقش و چاپ سربرگ و منوی کناری
function panel_begin(string $role, string $active, string $title): array
{
    $u = require_role($role);
    $pageTitle = $title;
    $activeNav = '';
    $noIndex = true;
    require __DIR__ . '/header.php';
    $unread = (int) db_val('SELECT COUNT(*) FROM Notifications WHERE UserId = ? AND IsRead = 0', [$u['UserId']]);
    $label = ['admin' => 'Administrator', 'seller' => 'Seller', 'customer' => 'Customer'][$role];
    ?>
    <div class="container-xxl panel">
        <button class="btn btn-glass panel-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#panelNav" aria-controls="panelNav"><i class="bi bi-layout-sidebar me-2"></i><?= e($label) ?> menu</button>
        <aside class="panel-side offcanvas-lg offcanvas-start" tabindex="-1" id="panelNav" aria-label="<?= e($label) ?> menu">
            <div class="offcanvas-header"><h2 class="h6 mb-0"><?= e($label) ?> menu</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#panelNav" aria-label="Close"></button></div>
            <div class="offcanvas-body side-body">
                <div class="panel-user">
                    <img class="avatar" src="<?= e(avatar_url($u['AvatarPath'])) ?>" width="68" height="68" alt="">
                    <h2><?= e($role === 'seller' ? $u['ShopName'] : $u['FullName']) ?></h2>
                    <p><?= e($u['Email']) ?></p>
                    <span class="badge bg-primary"><?= e($label) ?></span>
                </div>
                <nav class="side-nav" aria-label="Account">
                    <?php foreach (panel_menu($role) as $key => [$icon, $text, $href]): ?>
                        <a href="<?= e(url($href)) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><i class="bi <?= $icon ?>"></i><?= e($text) ?>
                            <?php if ($key === 'notifications' && $unread > 0): ?><span class="count"><?= $unread ?></span><?php endif; ?></a>
                    <?php endforeach; ?>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="m-0"><?= csrf_field() ?>
                        <button type="submit" class="text-danger"><i class="bi bi-box-arrow-right"></i>Logout</button></form>
                </nav>
            </div>
        </aside>
        <div class="panel-main">
    <?php
    return $u;
}

// بستن چیدمان پنل و چاپ پاورقی
function panel_end(): void
{
    echo '</div></div>';
    require __DIR__ . '/footer.php';
}

// کارت عددی داشبورد
function panel_stat(string $icon, $value, string $label): string
{
    return '<div class="stat-card"><i class="bi ' . e($icon) . '" aria-hidden="true"></i><strong>' . e($value) . '</strong><span>' . e($label) . '</span></div>';
}

/* ---------- گزارش فروش (فروشنده: کالاهای خودش، مدیر: همه‌چیز) ---------- */

// جمع فروش ۱۴ روز و ۱۲ ماه اخیر
function sales_report(?int $sellerId): array
{
    $where = "oi.Status <> 'cancelled'" . ($sellerId ? ' AND oi.SellerId = ' . (int) $sellerId : '');
    $query = fn(string $fmt, string $since) => array_column(db_all(
        "SELECT DATE_FORMAT(o.CreatedAt, '$fmt') AS K, SUM(oi.Quantity) AS Qty, SUM(oi.LineTotal) AS Amount
         FROM OrderItems oi INNER JOIN Orders o ON o.OrderId = oi.OrderId WHERE $where AND o.CreatedAt >= ? GROUP BY K", [$since]), null, 'K');

    $days = $months = [];
    $d = $query('%Y-%m-%d', date('Y-m-d', strtotime('-13 days')));
    for ($i = 13; $i >= 0; $i--) {
        $t = strtotime("-$i days");
        $k = date('Y-m-d', $t);
        $days[] = ['label' => date('j M', $t), 'qty' => (int) ($d[$k]['Qty'] ?? 0), 'amount' => (float) ($d[$k]['Amount'] ?? 0)];
    }
    $first = strtotime(date('Y-m-01'));
    $m = $query('%Y-%m', date('Y-m-01', strtotime('-11 months', $first)));
    for ($i = 11; $i >= 0; $i--) {
        $t = strtotime("-$i months", $first);
        $k = date('Y-m', $t);
        $months[] = ['label' => date('M y', $t), 'qty' => (int) ($m[$k]['Qty'] ?? 0), 'amount' => (float) ($m[$k]['Amount'] ?? 0)];
    }
    $all = db_one("SELECT COALESCE(SUM(oi.Quantity),0) AS Qty, COALESCE(SUM(oi.LineTotal),0) AS Amount, COUNT(DISTINCT oi.OrderId) AS Orders FROM OrderItems oi WHERE $where");
    return ['days' => $days, 'months' => $months, 'all' => $all];
}

/** نمودار ستونی یک‌سری همراه جدول داده */
// نمودار ستونی همراه جدول داده
function sales_chart(string $title, array $rows): string
{
    $max = max(1, ...array_column($rows, 'amount'));
    $total = array_sum(array_column($rows, 'amount'));
    $h = '<div class="glass-card p-4"><div class="d-flex flex-wrap justify-content-between gap-2"><h2 class="h5">' . e($title) . '</h2><strong>' . e(money($total)) . '</strong></div>';
    $h .= '<div class="chart" role="img" aria-label="' . e($title . ', total ' . money($total)) . '">';
    foreach ($rows as $r) {
        $pct = $r['amount'] > 0 ? max(2, round($r['amount'] / $max * 100, 1)) : 0;
        $h .= '<div class="chart-col" tabindex="0"><span class="chart-tip">' . e($r['label'] . ': ' . money($r['amount'])) . '</span><div class="chart-bar" style="height:' . $pct . '%"></div></div>';
    }
    $h .= '</div><div class="chart-x" aria-hidden="true">';
    foreach ($rows as $r) {
        $h .= '<span>' . e(strtok($r['label'], ' ')) . '</span>';
    }
    $h .= '</div><details class="mt-3"><summary>Show as table</summary><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Period</th><th>Books</th><th>Sales</th></tr></thead><tbody>';
    foreach (array_reverse($rows) as $r) {
        $h .= '<tr><td>' . e($r['label']) . '</td><td>' . (int) $r['qty'] . '</td><td>' . e(money($r['amount'])) . '</td></tr>';
    }
    return $h . '</tbody></table></div></details></div>';
}

/** پردازش فرم تماس، مشترک بین contact.php و api/contact.php. خروجی @return array<string,string> خطاها */
function contact_submit(array $in): array
// اعتبارسنجی و ذخیره‌ی پیام تماس
{
    $f = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
    $err = [];
    if (!v_len($f('name'), 2, 120))     $err['name'] = 'Please enter your name.';
    if (!v_email($f('email')))          $err['email'] = 'Please enter a valid email address.';
    if (!v_len($f('subject'), 3, 200))  $err['subject'] = 'Subject must be 3-200 characters.';
    if (!v_len($f('body'), 10, 3000))   $err['body'] = 'Message must be 10-3000 characters.';
    if (!$err && !rate_limit('contact', client_ip(), 5, 3600)) {
        $err['body'] = 'You have sent several messages recently. Please try again later.';
    }
    if (!$err) {
        db_exec('INSERT INTO Messages (UserId, Name, Email, Subject, Body) VALUES (?, ?, ?, ?, ?)',
            [current_user()['UserId'] ?? null, $f('name'), strtolower($f('email')), $f('subject'), $f('body')]);
    }
    return $err;
}
