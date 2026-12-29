<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها
$u = require_role('customer');
$error = null;

// ذخیره‌ی نظر
if (is_post()) {
    csrf_verify();
    $pid = post_int('product_id');
    $error = save_review($u['UserId'], $pid, post_int('rating'), post('comment'));
    if ($error === null) {
        flash('success', 'Thank you! Your review was saved.');
        redirect('customer/reviews.php');
    }
}

// کتاب‌های تحویل‌شده همراه نظر مشتری، اگر داده باشد
// همه‌ی کتاب‌هایی که این مشتری تحویل گرفته، همراه نظرش
$books = db_all(
    "SELECT p.ProductId, p.Title, p.Author, MAX(o.CreatedAt) AS BoughtAt, r.Rating, r.Comment,
            COALESCE((SELECT ImagePath FROM ProductImages i WHERE i.ProductId = p.ProductId ORDER BY i.IsPrimary DESC, i.SortOrder LIMIT 1), 'images/purplebook.jpg') AS ImagePath
     FROM OrderItems oi
     JOIN Orders o ON o.OrderId = oi.OrderId
     JOIN Products p ON p.ProductId = oi.ProductId
     LEFT JOIN Reviews r ON r.ProductId = p.ProductId AND r.UserId = o.UserId
     WHERE o.UserId = ? AND oi.Status = 'delivered'
     GROUP BY p.ProductId, p.Title, p.Author, r.Rating, r.Comment
     ORDER BY MAX(o.CreatedAt) DESC", [$u['UserId']]);
$focus = get_int('product');
// کتاب‌هایی که هنوز تحویل نشده‌اند
$pending = db_all(
    "SELECT oi.ProductTitle, o.OrderNumber, oi.Status FROM OrderItems oi JOIN Orders o ON o.OrderId = oi.OrderId
     WHERE o.UserId = ? AND oi.Status NOT IN ('delivered', 'cancelled')", [$u['UserId']]);

panel_begin('customer', 'reviews', 'My Reviews');
?>
<?php /* فرم‌های نظر */ ?>
<div class="glass-card p-4">
    <h1 class="h4">My reviews &amp; purchase history</h1>
    <p class="text-secondary">You can review a book once it has been delivered.</p><hr>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$books): ?><p class="text-secondary">No delivered books yet.</p><?php endif; ?>
    <?php foreach ($books as $b): $pid = (int) $b['ProductId']; ?>
        <div class="inset p-3 mb-3 <?= $focus === $pid ? 'border-primary' : '' ?>">
            <div class="d-flex gap-3">
                <img src="<?= e(image_url($b['ImagePath'])) ?>" class="thumb" alt="" loading="lazy">
                <div class="flex-grow-1 min-w-0">
                    <a class="fw-semibold text-decoration-none" href="<?= e(url('product-details.php?id=' . $pid)) ?>"><?= e($b['Title']) ?></a>
                    <div class="small text-secondary"><?= e($b['Author']) ?> · bought <?= e(fmt_date($b['BoughtAt'])) ?></div>
                    <form method="post" class="mt-2">
                        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $pid ?>">
<?php /* امتیاز ستاره‌ای (۱ تا ۵) */ ?>
                        <div class="rating-input mb-2">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" id="r<?= $pid ?>_<?= $i ?>" value="<?= $i ?>" <?= (int) ($b['Rating'] ?? 0) === $i ? 'checked' : '' ?>><label for="r<?= $pid ?>_<?= $i ?>" title="<?= $i ?> stars">★</label>
                            <?php endfor; ?>
                        </div>
                        <textarea aria-label="Your review of <?= e($b['Title']) ?>" name="comment" class="form-control mb-2" rows="2" maxlength="1000" placeholder="Share your thoughts about this book (optional)"><?= e($b['Comment'] ?? '') ?></textarea>
                        <button class="btn btn-sm btn-primary"><?= $b['Rating'] ? 'Update review' : 'Submit review' ?></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php /* هنوز تحویل نشده */ ?>
    <?php if ($pending): ?>
        <hr><h6>Waiting for delivery</h6>
        <?php foreach ($pending as $p): ?><div class="small text-secondary"><?= e($p['ProductTitle']) ?> — order <?= e($p['OrderNumber']) ?> (<?= e(order_status_label($p['Status'])) ?>)</div><?php endforeach; ?>
    <?php endif; ?>
</div>
<?php panel_end();
