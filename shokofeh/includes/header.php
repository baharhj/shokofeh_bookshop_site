<?php
/** سربرگ مشترک. قبل از include متغیرهای ‎$pageTitle و ‎$activeNav و در صورت نیاز ‎$pageDescription و ‎$noIndex را تنظیم کنید. */
// متغیرهای صفحه با مقدار پیش‌فرض
$pageTitle = $pageTitle ?? 'Online Book Store';
$activeNav = $activeNav ?? '';
$me        = current_user();
$cats      = categories_all();
$store     = setting('store_name');
$desc      = $pageDescription ?? setting('store_tagline');
$shopper   = may_shop();
$nav       = fn(string $k) => $activeNav === $k ? ' active" aria-current="page' : '';
?>
<?php /* بخش head: عنوان، متاتگ‌ها و فایل‌های استایل */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($store) ?></title>
    <meta name="description" content="<?= e(mb_substr($desc, 0, 160)) ?>">
    <?php if (!empty($noIndex)): ?><meta name="robots" content="noindex"><?php endif; ?>
    <meta name="theme-color" content="#6d3fd1">
<?php /* مقدارهایی که جاوااسکریپت می‌خواند (توکن CSRF، مسیر پایه، کاربر) */ ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="app-base" content="<?= e(base_url()) ?>">
    <meta name="app-user" content="<?= $me ? (int) $me['UserId'] : 0 ?>">
    <meta name="app-role" content="<?= e($me['RoleName'] ?? '') ?>">
    <link rel="icon" href="<?= e(url('images/favicon.png')) ?>">
    <link rel="preload" href="<?= e(url('assets/vendor/fonts/poppins-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<?php /* نوار اطلاعیه، اگر تنظیم شده باشد */ ?>
<?php if (setting('announcement') !== ''): ?><div class="announcement"><?= e(setting('announcement')) ?></div><?php endif; ?>

<?php /* سربرگ بالای سایت */ ?>
<header class="site-header">
    <div class="container-xxl bar">
<?php /* دکمه‌ی منوی موبایل و لوگو */ ?>
        <button class="btn btn-glass btn-icon d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="Open menu"><i class="bi bi-list"></i></button>
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($store) ?> home"><i class="bi bi-book-half" aria-hidden="true"></i><span><?= e($store) ?></span></a>

<?php /* منوی اصلی با دسته‌ها و لینک‌های دلخواه */ ?>
        <nav aria-label="Main">
            <ul class="main-nav">
                <li><a class="nav-link<?= $nav('home') ?>" href="<?= e(url('index.php')) ?>">Home</a></li>
                <li class="dropdown">
                    <button class="nav-link dropdown-toggle border-0 bg-transparent<?= $activeNav === 'books' ? ' active' : '' ?>" type="button" data-bs-toggle="dropdown" aria-expanded="false">Books</button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(url('products.php')) ?>">All books</a></li>
                        <?php foreach ($cats as $c): ?>
                            <li><a class="dropdown-item" href="<?= e(url('products.php?category=' . rawurlencode($c['Slug']))) ?>"><?= e($c['Name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php foreach (menu_items() as $m): ?>
                    <li><a class="nav-link<?= $nav($m['Url']) ?>" href="<?= e(link_url($m['Url'])) ?>"><?= e($m['Label']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

<?php /* جعبه‌ی جستجو با پیشنهاد زنده */ ?>
        <form class="search-box" method="get" action="<?= e(url('products.php')) ?>" role="search">
            <input class="form-control" type="search" name="q" id="searchInput" placeholder="Search books or authors" aria-label="Search books" autocomplete="off" maxlength="80">
            <div id="searchResults" class="search-results"></div>
        </form>

<?php /* دکمه‌های سبد، علاقه‌مندی و حساب کاربری */ ?>
        <div class="header-actions">
            <?php if ($shopper): ?>
                <button class="btn btn-glass btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-label="Shopping cart">
                    <i class="bi bi-bag"></i><span id="cartCount" class="count-badge"><?= cart_count() ?></span></button>
                <button class="btn btn-glass btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#wishlistSidebar" aria-label="Wishlist">
                    <i class="bi bi-heart"></i><span id="wishlistCount" class="count-badge"><?= count(wishlist_ids()) ?></span></button>
            <?php endif; ?>
            <?php if (!$me): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('login.php')) ?>" data-open-auth="#loginTab">Login</a>
                <a class="btn btn-outline-primary btn-sm d-none d-sm-inline-block" href="<?= e(url('register.php')) ?>" data-open-auth="#registerTab">Register</a>
            <?php else: ?>
                <div class="dropdown">
                    <button class="btn btn-glass dropdown-toggle d-flex align-items-center gap-2 p-1 pe-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <img class="avatar" src="<?= e(avatar_url($me['AvatarPath'])) ?>" width="32" height="32" alt="">
                        <span class="d-none d-md-inline text-truncate" style="max-width:110px"><?= e($me['FirstName']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach (panel_menu($me['RoleName']) as [$icon, $label, $href]): ?>
                            <li><a class="dropdown-item" href="<?= e(url($href)) ?>"><i class="bi <?= $icon ?> me-2"></i><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                        <li><hr class="dropdown-divider"></li>
<?php /* برای مهمان: ورود و ثبت‌نام */ ?>
                        <li><form method="post" action="<?= e(url('logout.php')) ?>" class="m-0"><?= csrf_field() ?>
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button></form></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php /* منوی کشویی موبایل */ ?>
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu" aria-label="Menu">
    <div class="offcanvas-header"><h2 class="h5 mb-0"><?= e($store) ?></h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body">
        <nav class="side-nav">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('products.php')) ?>">All books</a>
            <?php foreach ($cats as $c): ?><a class="ps-4" href="<?= e(url('products.php?category=' . rawurlencode($c['Slug']))) ?>"><?= e($c['Name']) ?></a><?php endforeach; ?>
            <?php foreach (menu_items() as $m): ?><a href="<?= e(link_url($m['Url'])) ?>"><?= e($m['Label']) ?></a><?php endforeach; ?>
            <?php if ($me): ?><a href="<?= e(url(home_for_role($me['RoleName']))) ?>"><i class="bi bi-person-circle"></i>My panel</a>
            <?php else: ?><a href="<?= e(url('login.php')) ?>"><i class="bi bi-box-arrow-in-right"></i>Login</a><a href="<?= e(url('register.php')) ?>"><i class="bi bi-person-plus"></i>Register</a><?php endif; ?>
        </nav>
    </div>
</div>

<?php /* شروع محتوای اصلی و نمایش پیام‌های یک‌باره */ ?>
<main id="main">
    <?php $flashHtml = flash_render(); if ($flashHtml !== ''): ?><div class="container-xxl pt-3"><?= $flashHtml ?></div><?php endif; ?>
