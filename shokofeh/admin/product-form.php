<?php
require __DIR__ . '/../includes/init.php';
// مدیر: افزودن یا ویرایش هر کتاب
$u = require_role('admin');

$id = get_int('id', post_int('id'));
$p = null;
// حالت ویرایش: خواندن کتاب
if ($id > 0) {
    $p = db_one('SELECT * FROM Products WHERE ProductId = ? AND IsDeleted = 0', [$id]);
    if (!$p) {
        render_error_page(404, 'Book not found', 'This book does not exist.');
    }
}
// فروشنده‌ی صاحب کتاب
$sid = $p ? (int) $p['SellerId'] : (int) db_val('SELECT SellerId FROM Sellers WHERE SellerId = ?', [get_int('seller')]);
if (!$sid) {
    redirect('admin/products.php');
}
// نمایش فرم مشترک کتاب
$backTo = 'admin/products.php';
$panelRole = 'admin';
require ROOT_PATH . '/includes/panel/product-form.php';
