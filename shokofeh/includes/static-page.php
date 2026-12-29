<?php
/** نمایش صفحه‌ای که متنش در مدیریت > صفحه‌ها ویرایش می‌شود. متغیر ‎$slug لازم است. */
// خواندن متن صفحه که مدیر ویرایش کرده
$page = page_get($slug);
$pageTitle = $page['Title'];
$pageDescription = $page['Intro'];
$activeNav = $slug . '.php';
require __DIR__ . '/header.php';
?>
<?php /* بنر عنوان و محتوای صفحه */ ?>
<div class="page-hero"><div class="container-xxl text-center"><h1><?= e($page['Title']) ?></h1><p class="mx-auto"><?= e($page['Intro']) ?></p></div></div>
<section class="section"><div class="container-xxl">
    <article class="glass-card prose text-block"><?= page_body_html($page['Body']) ?></article>
<?php /* صفحه‌ی «درباره ما» آمار زنده از دیتابیس هم نشان می‌دهد */ ?>
    <?php if ($slug === 'about'): // عددهای زنده از دیتابیس، نه ساختگی?>
    <div class="stat-grid mt-4">
        <?= panel_stat('bi-book', (int) db_val('SELECT COUNT(*) FROM vw_ProductCatalog WHERE IsDeleted = 0 AND IsPublished = 1'), 'Books available') ?>
        <?= panel_stat('bi-tags', count(categories_all()), 'Categories') ?>
        <?= panel_stat('bi-box-seam', (int) db_val("SELECT COUNT(*) FROM Orders WHERE Status = 'delivered'"), 'Orders delivered') ?>
    </div>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
