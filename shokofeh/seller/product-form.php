<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// ویرایش: کتاب باید متعلق به همین فروشنده باشد
$id = get_int('id', post_int('id'));
$p = null;
if ($id > 0) {
    $p = db_one('SELECT * FROM Products WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0', [$id, $sid]);   // بررسی مالکیت
    if (!$p) {
        render_error_page(404, 'Book not found', 'This book does not exist in your shop.');
    }
}
// نمایش فرم مشترک کتاب
$backTo = 'seller/products.php';
require ROOT_PATH . '/includes/panel/product-form.php';
