<?php
require __DIR__ . '/includes/init.php';

// خواندن کتاب درخواستی
$id = get_int('id');
$p  = $id > 0 ? catalog_get($id) : null;
if (!$p) {
    render_error_page(404, 'Book not found', 'This book does not exist or is no longer available.');
}

// داده‌های مرتبط: موجودی، علاقه‌مندی، نظرها، عکس‌ها و کتاب‌های مشابه
$me      = current_user();
$stock   = stock_info($p);
$liked   = in_array($p['ProductId'], wishlist_ids(), true);
$reviews = product_reviews($id, 30);
$related = catalog_related($p, 4);
$images  = db_all('SELECT ImagePath FROM ProductImages WHERE ProductId = ? ORDER BY IsPrimary DESC, SortOrder, ImageId', [$id]);
$canReview = $me && $me['RoleName'] === 'customer' && can_review($me['UserId'], $id);

// هر بازدیدکننده در نشستش یک بار شمرده می‌شود
if (may_shop() && empty($_SESSION['seen'][$p['ProductId']])) {
    db_exec('UPDATE Products SET ViewCount = ViewCount + 1 WHERE ProductId = ?', [$p['ProductId']]);
    $_SESSION['seen'][$p['ProductId']] = 1;
}
$pageTitle = $p['Title'];
$pageDescription = $p['Title'] . ' by ' . $p['Author'] . '. ' . ($p['Description'] ?? '');
$activeNav = 'books';
require __DIR__ . '/includes/header.php';
?>
<div class="pt-3">
    <div class="container-xxl">
<?php /* مسیر راهنما (breadcrumb) */ ?>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('products.php?category=' . rawurlencode($p['CategorySlug']))) ?>"><?= e($p['CategoryName']) ?></a></li>
            <li class="breadcrumb-item active"><?= e($p['Title']) ?></li>
        </ol></nav>
    </div>
</div>

<section class="section">
    <div class="container-xxl">
        <div class="glass-card p-3 p-md-4"><div class="row g-4">
<?php /* عکس‌های جلد */ ?>
            <div class="col-md-5">
                <img class="detail-cover" src="<?= e(image_url($p['ImagePath'])) ?>" alt="<?= e($p['Title']) ?>">
                <?php if (count($images) > 1): ?>
                    <div class="d-flex gap-2 mt-3 flex-wrap">
                        <?php foreach ($images as $im): ?><img src="<?= e(image_url($im['ImagePath'])) ?>" width="70" class="thumb" alt="" loading="lazy"><?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
<?php /* عنوان، نویسنده، امتیاز، قیمت، موجودی و مشخصات */ ?>
            <div class="col-md-7">
                <span class="badge bg-primary mb-2"><?= e($p['CategoryName']) ?></span>
                <h1 class="h2"><?= e($p['Title']) ?></h1>
                <p class="text-secondary mb-2">by <strong><?= e($p['Author']) ?></strong></p>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <?= stars_html($p['AvgRating']) ?>
                    <span class="text-secondary small"><?= $p['ReviewCount'] ? number_format($p['AvgRating'], 1) . ' (' . $p['ReviewCount'] . ' review' . ($p['ReviewCount'] === 1 ? '' : 's') . ')' : 'No reviews yet' ?></span>
                </div>
                <?= price_html($p, 'h3') ?>
                <?php if ($p['HasDiscount'] && $p['DiscountEnd']): ?>
                    <p class="text-danger small mb-2">Sale ends <?= e(fmt_date($p['DiscountEnd'], true)) ?></p>
                <?php endif; ?>
                <p class="stock <?= e($stock['class']) ?> fw-semibold"><?= e($stock['label']) ?></p>
                <p><?= nl2br(e($p['Description'] ?? '')) ?></p>
                <ul class="list-unstyled text-secondary">
                    <li><strong>Publisher:</strong> <?= e($p['Publisher'] ?? '—') ?></li>
                    <li><strong>Pages:</strong> <?= e($p['Pages'] ?? '—') ?></li>
                    <li><strong>Language:</strong> <?= e($p['Language']) ?></li>
                    <li><strong>Sold by:</strong> <?= e($p['ShopName']) ?></li>
                </ul>

<?php /* دکمه‌های تعداد، افزودن به سبد و علاقه‌مندی */ ?>
                <?php if (may_shop()): $max = max(1, min($p['Stock'], (int) setting('max_qty_per_item'))); ?>
                <div class="d-flex flex-wrap gap-2 align-items-center mt-4">
                    <div class="quantity-control">
                        <button type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                        <input id="detailQty" type="number" value="1" min="1" max="<?= $max ?>" aria-label="Quantity">
                        <button type="button" data-qty-step="1" aria-label="Increase">+</button>
                    </div>
                    <button type="button" class="btn btn-primary btn-lg" id="detailAdd" data-id="<?= $p['ProductId'] ?>" <?= $p['Stock'] <= 0 ? 'disabled' : '' ?>><i class="bi bi-bag-plus"></i> Add to cart</button>
                    <button type="button" class="btn btn-glass btn-icon wishlist-btn<?= $liked ? ' active' : '' ?>" data-id="<?= $p['ProductId'] ?>" aria-label="Wishlist" aria-pressed="<?= $liked ? 'true' : 'false' ?>"><i class="bi <?= $liked ? 'bi-heart-fill' : 'bi-heart' ?>"></i></button>
                </div>
                <?php else: ?>
                    <div class="alert alert-info mt-4">Use a customer account to buy books.</div>
                <?php endif; ?>
            </div>
        </div></div>

        <div class="row g-4 mt-2">
<?php /* نظرهای مشتریان */ ?>
            <div class="col-lg-8">
                <h2 class="h4 mb-3">Customer Reviews</h2>
                <?php if ($canReview): ?>
                    <p><a class="btn btn-outline-primary btn-sm" href="<?= e(url('customer/reviews.php?product=' . $p['ProductId'])) ?>"><i class="bi bi-pencil"></i> Write or edit your review</a></p>
                <?php endif; ?>
                <?php if (!$reviews): ?>
                    <p class="text-muted">No reviews yet.</p>
                <?php endif; ?>
                <?php foreach ($reviews as $r): ?>
                    <div class="glass-card p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($r['FirstName'] . ' ' . mb_substr($r['LastName'], 0, 1) . '.') ?></strong>
                            <small class="text-muted"><?= e(fmt_date($r['CreatedAt'])) ?></small>
                        </div>
                        <div class="text-warning"><?= str_repeat('★', (int) $r['Rating']) . str_repeat('☆', 5 - (int) $r['Rating']) ?></div>
                        <?php if ($r['Comment']): ?><p class="mb-0 mt-2"><?= nl2br(e($r['Comment'])) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

<?php /* کتاب‌های مرتبط */ ?>
        <?php if ($related): ?>
            <h2 class="h4 mt-5 mb-3">Related books</h2>
            <div class="row g-3 g-lg-4">
                <?php foreach ($related as $r) { echo book_card($r, true, 'col-6 col-md-4 col-lg-3'); } ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
