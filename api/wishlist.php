<?php
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

/* درخواست GET فهرست را می‌دهد. POST با {action: toggle|remove, product_id}. فقط مشتری‌ها. */
// داده‌ی علاقه‌مندی که برای جاوااسکریپت فرستاده می‌شود
function wishlist_payload(int $uid): array
{
    $items = wishlist_items($uid);
    return [
        'count' => count($items),
        'ids'   => array_map(fn($p) => $p['ProductId'], $items),
        'items' => array_map(fn($p) => [
            'id' => $p['ProductId'], 'title' => $p['Title'], 'author' => $p['Author'],
            'price' => money($p['EffectivePrice']), 'image' => image_url($p['ImagePath']),
            'in_stock' => $p['Stock'] > 0, 'details' => url('product-details.php?id=' . $p['ProductId']),
        ], $items),
    ];
}

// فقط مشتری‌ها
$me = require_role('customer');            // مهمان کد 401 و نقش‌های دیگر 403 می‌گیرند
// درخواست GET فهرست را برمی‌گرداند
if (!is_post()) {
    api_ok('', ['wishlist' => wishlist_payload($me['UserId'])]);
}
api_input();
csrf_verify();
$pid = post_int('product_id');
// افزودن یا حذف (تغییر وضعیت)
if (post('action') === 'toggle') {
    if (!catalog_get($pid)) {
        api_error('Book not found.', 404);
    }
    $added = wishlist_toggle($me['UserId'], $pid);
    api_ok($added ? 'Added to your wishlist.' : 'Removed from your wishlist.', ['added' => $added, 'wishlist' => wishlist_payload($me['UserId'])]);
}
// حذف یک کتاب
if (post('action') === 'remove') {
    db_exec('DELETE wi FROM WishlistItems wi INNER JOIN Wishlists w ON w.WishlistId = wi.WishlistId WHERE w.UserId = ? AND wi.ProductId = ?', [$me['UserId'], $pid]);
    api_ok('Removed from your wishlist.', ['wishlist' => wishlist_payload($me['UserId'])]);
}
api_error('Unknown action.', 400);
