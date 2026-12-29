<?php
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

/* درخواست GET سبد را می‌دهد. POST با {action: add|set|remove, product_id, qty} سبد به‌روز را می‌دهد. */
// داده‌ی سبد که برای جاوااسکریپت فرستاده می‌شود
function cart_payload(): array
{
    $s = cart_summary();
    return array_intersect_key($s, array_flip(['count', 'lines', 'subtotal', 'discount', 'shipping', 'tax', 'total', 'coupon', 'discount_cents']));
}

// فقط خریدارها سبد دارند
if (!may_shop()) {
    api_error('This account does not have a shopping cart.', 403);
}
// درخواست GET سبد را برمی‌گرداند
if (!is_post()) {
    api_ok('', ['cart' => cart_payload()]);
}
// درخواست POST: خواندن ورودی و بررسی توکن
api_input();
csrf_verify();
$pid = post_int('product_id');
$qty = post_int('qty', 1);
// افزودن، تعیین تعداد یا حذف
switch (post('action')) {
    case 'add':    $res = cart_add($pid, $qty); break;
    case 'set':    $res = cart_set_qty($pid, $qty); break;
    case 'remove': cart_remove($pid); $res = ['ok' => true, 'message' => 'Item removed from your cart.']; break;
    default:       api_error('Unknown action.', 400);
}
// برگرداندن نتیجه همراه سبد به‌روز
api_response($res['ok'] ? 'success' : 'error', $res['message'], ['cart' => cart_payload()], $res['ok'] ? 200 : 422);
