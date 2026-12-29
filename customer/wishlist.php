<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها
$u = require_role('customer');

// حذف کتاب یا افزودن آن به سبد
if (is_post()) {
    csrf_verify();
    $pid = post_int('product_id');
    if (post('action') === 'remove') {
        db_exec('DELETE wi FROM WishlistItems wi JOIN Wishlists w ON w.WishlistId = wi.WishlistId WHERE w.UserId = ? AND wi.ProductId = ?', [$u['UserId'], $pid]);
        flash('success', 'Removed from your wishlist.');
    } elseif (post('action') === 'add_to_cart') {
        $r = cart_add($pid, 1);
        flash($r['ok'] ? 'success' : 'danger', $r['message']);
    }
    redirect('customer/wishlist.php');
}
// خواندن فهرست علاقه‌مندی
$items = wishlist_items($u['UserId']);
panel_begin('customer', 'wishlist', 'My Wishlist');
?>
<?php /* کارت‌های علاقه‌مندی */ ?>
<div class="glass-card p-4">
    <h1 class="h4 mb-3">My wishlist</h1>
    <?php if (!$items): ?>
        <div class="text-center py-5"><i class="bi bi-heart fs-1 text-secondary"></i><h5 class="mt-3">Your wishlist is empty</h5><a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Browse books</a></div>
    <?php else: ?>
        <div class="row g-3">
        <?php foreach ($items as $p): $s = stock_info($p); ?>
            <div class="col-md-6"><div class="inset d-flex p-3 gap-3 h-100">
                <img src="<?= e(image_url($p['ImagePath'])) ?>" class="thumb" alt="" loading="lazy">
                <div class="flex-grow-1 min-w-0">
                    <a class="fw-semibold text-decoration-none" href="<?= e(url('product-details.php?id=' . $p['ProductId'])) ?>"><?= e($p['Title']) ?></a>
                    <div class="small text-secondary"><?= e($p['Author']) ?></div>
                    <div><?= e(money($p['EffectivePrice'])) ?> · <span class="<?= e($s['class']) ?> small"><?= e($s['label']) ?></span></div>
                    <div class="d-flex gap-2 mt-2">
                        <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="add_to_cart"><input type="hidden" name="product_id" value="<?= $p['ProductId'] ?>"><button class="btn btn-sm btn-primary" <?= $p['Stock'] <= 0 ? 'disabled' : '' ?>><i class="bi bi-cart-plus"></i> Add to cart</button></form>
                        <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= $p['ProductId'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </div>
                </div></div></div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php panel_end();
