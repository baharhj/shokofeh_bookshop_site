<?php
require __DIR__ . '/includes/init.php';

// عضویت خبرنامه به صورت پیام برای فروشگاه ذخیره می‌شود
// عضویت خبرنامه در جدول Messages برای صاحب فروشگاه ذخیره می‌شود.
if (is_post() && post('action') === 'newsletter') {
    csrf_verify();
    $email = strtolower(post('email'));
    if (!v_email($email)) {
        flash('danger', 'Please enter a valid email address.');
    } elseif (!rate_limit('newsletter', client_ip(), 5, 3600)) {
        flash('danger', 'Please try again later.');
    } else {
        if (!db_val("SELECT 1 FROM Messages WHERE Email = ? AND Subject = 'Newsletter subscription'", [$email])) {
            db_exec("INSERT INTO Messages (UserId, Name, Email, Subject, Body) VALUES (?, 'Newsletter', ?, 'Newsletter subscription', 'Please add this address to the newsletter.')",
                [current_user()['UserId'] ?? null, $email]);
        }
        flash('success', 'Thank you for subscribing!');
    }
    redirect('index.php');
}

// خواندن داده‌های صفحه‌ی اصلی
$cats    = categories_all();
$counts  = category_counts();
$banners = banners_active('hero');
$promos  = banners_active('promo');
$reviews = latest_reviews(3);
$sections = array_filter(explode(',', setting('home_sections')));
$titles  = home_section_types();
$more    = ['bestselling' => 'sort=bestselling', 'newest' => 'sort=newest', 'popular' => 'sort=popular', 'viewed' => 'sort=views', 'featured' => '', 'deals' => 'discounted=1'];
$icons   = ['fantasy' => 'bi-stars', 'science-fiction' => 'bi-rocket-takeoff', 'dystopian' => 'bi-buildings', 'young-adult' => 'bi-book-half', 'fantasy-romance' => 'bi-heart'];

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<?php /* تیتر اصلی پنهان برای صفحه‌خوان‌ها */ ?>
<h1 class="visually-hidden"><?= e(setting('store_name')) ?> online bookstore</h1>
<?php if ($banners): ?>
<?php /* اسلایدر تصاویر */ ?>
<section class="hero"><div class="container-xxl">
    <div id="heroSlider" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="7000">
        <div class="carousel-inner">
            <?php foreach ($banners as $i => $b): ?>
                <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
                    <img src="<?= e(url($b['ImagePath'])) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                    <div class="hero-panel">
                        <?php if ($b['Tag']): ?><span class="eyebrow"><?= e($b['Tag']) ?></span><?php endif; ?>
                        <h2><?= e($b['Title']) ?></h2>
                        <?php if ($b['Body']): ?><p><?= e($b['Body']) ?></p><?php endif; ?>
                        <?php if ($b['LinkUrl']): ?><a class="btn btn-primary" href="<?= e(link_url($b['LinkUrl'])) ?>"><?= e($b['ButtonText'] ?: 'View') ?></a><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($banners) > 1): ?>
            <div class="carousel-indicators">
                <?php foreach ($banners as $i => $b): ?><button type="button" data-bs-target="#heroSlider" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div></section>
<?php endif; ?>

<?php /* کارت‌های دسته‌بندی */ ?>
<section class="section"><div class="container-xxl">
    <div class="section-head"><div><span class="eyebrow">Categories</span><h2>Explore by category</h2></div></div>
    <div class="row g-3">
        <?php foreach ($cats as $c): $n = $counts[(int) $c['CategoryId']] ?? 0; ?>
            <div class="col-6 col-md-4 col-xl"><a class="category-card" href="<?= e(url('products.php?category=' . rawurlencode($c['Slug']))) ?>">
                <i class="bi <?= e($icons[$c['Slug']] ?? 'bi-book') ?>" aria-hidden="true"></i><strong><?= e($c['Name']) ?></strong><span><?= $n ?> <?= $n === 1 ? 'book' : 'books' ?></span></a></div>
        <?php endforeach; ?>
    </div>
</div></section>

<?php /* بخش‌های کتاب که مدیر انتخاب کرده */ ?>
<?php foreach ($sections as $type): if (!isset($titles[$type])) continue; $books = catalog_section($type, 4); if (!$books) continue; ?>
<section class="section"><div class="container-xxl">
    <div class="section-head"><h2><?= e($titles[$type]) ?></h2><a class="btn btn-glass btn-sm" href="<?= e(url('products.php?' . $more[$type])) ?>">View all</a></div>
    <div class="row g-3 g-lg-4"><?php foreach ($books as $p) { echo book_card($p, true, 'col-6 col-md-4 col-lg-3'); } ?></div>
</div></section>
<?php endforeach; ?>

<?php /* بنرهای تبلیغاتی */ ?>
<?php if ($promos): ?>
<section class="section"><div class="container-xxl"><div class="row g-4">
    <?php foreach ($promos as $b): ?>
        <div class="col-md-6"><div class="glass-card p-3 h-100 d-flex gap-3 align-items-center">
            <img class="thumb" style="width:110px;height:150px" src="<?= e(url($b['ImagePath'])) ?>" alt="" loading="lazy">
            <div class="min-w-0"><?php if ($b['Tag']): ?><span class="eyebrow"><?= e($b['Tag']) ?></span><?php endif; ?><h2 class="h5"><?= e($b['Title']) ?></h2><p class="small mb-2"><?= e($b['Body']) ?></p>
                <?php if ($b['LinkUrl']): ?><a class="btn btn-primary btn-sm" href="<?= e(link_url($b['LinkUrl'])) ?>"><?= e($b['ButtonText'] ?: 'View') ?></a><?php endif; ?></div>
        </div></div>
    <?php endforeach; ?>
</div></div></section>
<?php endif; ?>

<?php /* آخرین نظرهای خوانندگان */ ?>
<?php if ($reviews): ?>
<section class="section"><div class="container-xxl">
    <div class="section-head"><h2>What readers say</h2></div>
    <div class="row g-4">
        <?php foreach ($reviews as $r): ?>
            <div class="col-md-4"><figure class="glass-card p-4 h-100 m-0">
                <div class="stars mb-2" aria-label="<?= (int) $r['Rating'] ?> out of 5"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int) $r['Rating']) ?></div>
                <blockquote class="mb-3"><?= e(mb_strimwidth($r['Comment'], 0, 220, '…')) ?></blockquote>
                <figcaption class="small text-secondary"><?= e($r['FirstName'] . ' ' . mb_substr($r['LastName'], 0, 1) . '.') ?> on <a href="<?= e(url('product-details.php?id=' . (int) $r['ProductId'])) ?>"><?= e($r['Title']) ?></a></figcaption>
            </figure></div>
        <?php endforeach; ?>
    </div>
</div></section>
<?php endif; ?>

<?php /* ویژگی‌های فروشگاه */ ?>
<section class="section"><div class="container-xxl">
    <div class="row g-3">
        <?php foreach ([['bi-truck', 'Order tracking', 'Follow every step of your order.'], ['bi-shield-check', 'Protected account', 'Your password is stored encrypted.'], ['bi-arrow-counterclockwise', 'Easy cancellation', 'Cancel before the seller prepares it.'], ['bi-headset', 'Support', 'Write to us through the contact page.']] as [$i, $t, $d]): ?>
            <div class="col-sm-6 col-lg-3"><div class="glass-card feature"><i class="bi <?= $i ?>" aria-hidden="true"></i><div><h3><?= $t ?></h3><p><?= $d ?></p></div></div></div>
        <?php endforeach; ?>
    </div>
<?php /* فرم خبرنامه */ ?>
    <div class="glass-card p-4 mt-4">
        <form method="post" class="row g-2 align-items-center">
            <?= csrf_field() ?><input type="hidden" name="action" value="newsletter">
            <div class="col-lg-5"><h2 class="h5 mb-0">Join the newsletter</h2><p class="small text-secondary mb-0">News about new books and offers.</p></div>
            <div class="col-sm-8 col-lg-5"><label class="visually-hidden" for="nlEmail">Email</label><input id="nlEmail" type="email" name="email" class="form-control" placeholder="Your email" required maxlength="190"></div>
            <div class="col-sm-4 col-lg-2"><button class="btn btn-primary w-100">Subscribe</button></div>
        </form>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
