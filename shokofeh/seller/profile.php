<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];
require ROOT_PATH . '/includes/panel/account.php';
$errors = []; $pwError = null;
$shop = db_one('SELECT * FROM Sellers WHERE SellerId = ?', [$sid]);

// ذخیره‌ی مشخصات فروشگاه یا تغییرات حساب
if (is_post()) {
    csrf_verify();
    if (post('action') === 'shop') {
        $f = ['shop' => post('shop_name'), 'desc' => post('description'), 'email' => strtolower(post('contact_email')), 'phone' => post('contact_phone'), 'addr' => post('address'),
              'first' => post('first_name'), 'last' => post('last_name')];
        // اعتبارسنجی فیلدها
        if (!v_len($f['shop'], 2, 120)) $errors['shop_name'] = 'Shop name must be 2-120 characters.';
        if (mb_strlen($f['desc']) > 1000) $errors['description'] = 'Description is too long (max 1000).';
        if ($f['email'] !== '' && !v_email($f['email'])) $errors['contact_email'] = 'Enter a valid email.';
        if ($f['phone'] !== '' && !v_phone($f['phone'])) $errors['contact_phone'] = 'Enter a valid phone number.';
        if (mb_strlen($f['addr']) > 300) $errors['address'] = 'Address is too long.';
        if (!v_len($f['first'], 2, 60)) $errors['first_name'] = 'First name is required.';
        if (!v_len($f['last'], 2, 60))  $errors['last_name'] = 'Last name is required.';
        if (!$errors) {
            // به‌روزرسانی هم‌زمان فروشگاه و صاحب آن
            db_transaction(function () use ($f, $sid, $u) {
                db_exec('UPDATE Sellers SET ShopName=?, Description=?, ContactEmail=?, ContactPhone=?, Address=? WHERE SellerId = ?',
                    [$f['shop'], $f['desc'] ?: null, $f['email'] ?: null, $f['phone'] ?: null, $f['addr'] ?: null, $sid]);
                db_exec('UPDATE Users SET FirstName=?, LastName=?, UpdatedAt=NOW() WHERE UserId = ?', [$f['first'], $f['last'], $u['UserId']]);
            });
            flash('success', 'Your shop profile was updated.');
            redirect('seller/profile.php');
        }
    } else {
        $pwError = account_actions($u, 'seller/profile.php');
    }
}
$v = fn($k, $d) => isset($_POST[$k]) ? e($_POST[$k]) : e($d ?? '');
panel_begin('seller', 'profile', 'Shop Profile');
?>
<?php /* فرم مشخصات فروشگاه */ ?>
<div class="glass-card p-3 p-md-4 mb-4"><h1 class="h4 mb-3">Shop information</h1>
    <form method="post" class="row g-3" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="shop">
        <div class="col-12"><label class="form-label" for="f_shop_name">Shop name</label><input id="f_shop_name" name="shop_name" class="form-control <?= isset($errors['shop_name']) ? 'is-invalid' : '' ?>" value="<?= $v('shop_name', $shop['ShopName']) ?>" maxlength="120" required><?= field_error($errors, 'shop_name') ?></div>
        <div class="col-12"><label class="form-label" for="f_description">About the shop</label><textarea id="f_description" name="description" rows="3" maxlength="1000" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= $v('description', $shop['Description']) ?></textarea><?= field_error($errors, 'description') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_contact_email">Contact email</label><input id="f_contact_email" name="contact_email" type="email" class="form-control <?= isset($errors['contact_email']) ? 'is-invalid' : '' ?>" value="<?= $v('contact_email', $shop['ContactEmail']) ?>"><?= field_error($errors, 'contact_email') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_contact_phone">Contact phone</label><input id="f_contact_phone" name="contact_phone" class="form-control <?= isset($errors['contact_phone']) ? 'is-invalid' : '' ?>" value="<?= $v('contact_phone', $shop['ContactPhone']) ?>"><?= field_error($errors, 'contact_phone') ?></div>
        <div class="col-12"><label class="form-label" for="f_address">Shop address</label><input id="f_address" name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" value="<?= $v('address', $shop['Address']) ?>" maxlength="300"><?= field_error($errors, 'address') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_first_name">Your first name</label><input id="f_first_name" name="first_name" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" value="<?= $v('first_name', $u['FirstName']) ?>"><?= field_error($errors, 'first_name') ?></div>
        <div class="col-md-6"><label class="form-label" for="f_last_name">Your last name</label><input id="f_last_name" name="last_name" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" value="<?= $v('last_name', $u['LastName']) ?>"><?= field_error($errors, 'last_name') ?></div>
        <div class="col-12"><button class="btn btn-primary">Save changes</button> <span class="text-secondary small ms-2">Login email: <?= e($u['Email']) ?></span></div>
    </form></div>
<?php /* کادرهای عکس و رمز */ ?>
<?php account_blocks($u, $pwError);
panel_end();
