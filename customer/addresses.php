<?php
require __DIR__ . '/../includes/init.php';
// فقط مشتری‌ها
$u = require_role('customer');
$errors = [];
$editId = get_int('edit');

// پردازش فرم‌ها
if (is_post()) {
    csrf_verify();
    $action = post('action');
    $aid = post_int('address_id');
    // بررسی اینکه آدرس متعلق به همین کاربر است
    $own = fn(int $id) => $id > 0 && db_val('SELECT 1 FROM Addresses WHERE AddressId = ? AND UserId = ?', [$id, $u['UserId']]);

    // حذف آدرس
    if ($action === 'delete' && $own($aid)) {
        $wasDefault = (int) db_val('SELECT IsDefault FROM Addresses WHERE AddressId = ?', [$aid]);
        db_exec('DELETE FROM Addresses WHERE AddressId = ? AND UserId = ?', [$aid, $u['UserId']]);   // سفارش‌ها نسخه‌ی خودشان از آدرس را دارند
        if ($wasDefault) {
            db_exec('UPDATE Addresses SET IsDefault = 1 WHERE UserId = ? ORDER BY AddressId LIMIT 1', [$u['UserId']]);
        }
        flash('success', 'Address deleted.');
        redirect('customer/addresses.php');
    }
    // تعیین آدرس پیش‌فرض
    if ($action === 'default' && $own($aid)) {
        db_transaction(function () use ($u, $aid) {
            db_exec('UPDATE Addresses SET IsDefault = 0 WHERE UserId = ?', [$u['UserId']]);
            db_exec('UPDATE Addresses SET IsDefault = 1 WHERE AddressId = ? AND UserId = ?', [$aid, $u['UserId']]);
        });
        flash('success', 'Default address updated.');
        redirect('customer/addresses.php');
    }
    // افزودن یا ویرایش آدرس
    if ($action === 'save') {
        $f = ['title' => post('title'), 'full_name' => post('full_name'), 'phone' => post('phone'), 'country' => post('country'),
              'city' => post('city'), 'street' => post('street'), 'postal' => post('postal_code')];
        // اعتبارسنجی فیلدها
        if (!v_len($f['title'], 2, 60))     $errors['title'] = 'Give the address a short name (e.g. Home).';
        if (!v_len($f['full_name'], 3, 120)) $errors['full_name'] = 'Enter the receiver name.';
        if (!v_phone($f['phone']))          $errors['phone'] = 'Enter a valid phone number.';
        if (!v_len($f['country'], 2, 80))   $errors['country'] = 'Enter the country.';
        if (!v_len($f['city'], 2, 80))      $errors['city'] = 'Enter the city.';
        if (!v_len($f['street'], 8, 300))   $errors['street'] = 'Enter the full address.';
        if (!v_len($f['postal'], 3, 20))    $errors['postal_code'] = 'Enter the postal code.';
        if ($aid > 0 && !$own($aid)) { $errors['title'] = 'Address not found.'; }
        // ذخیره؛ فقط یک آدرس می‌تواند پیش‌فرض باشد
        if (!$errors) {
            $makeDefault = post('is_default') === '1' || !db_val('SELECT 1 FROM Addresses WHERE UserId = ?', [$u['UserId']]);
            db_transaction(function () use ($u, $aid, $f, $makeDefault) {
                if ($makeDefault) db_exec('UPDATE Addresses SET IsDefault = 0 WHERE UserId = ?', [$u['UserId']]);
                if ($aid > 0) {
                    db_exec('UPDATE Addresses SET Title=?, FullName=?, Phone=?, Country=?, City=?, Street=?, PostalCode=?, IsDefault = CASE WHEN ? = 1 THEN 1 ELSE IsDefault END WHERE AddressId = ? AND UserId = ?',
                        [$f['title'], $f['full_name'], $f['phone'], $f['country'], $f['city'], $f['street'], $f['postal'], $makeDefault ? 1 : 0, $aid, $u['UserId']]);
                } else {
                    db_exec('INSERT INTO Addresses (UserId, Title, FullName, Phone, Country, City, Street, PostalCode, IsDefault) VALUES (?,?,?,?,?,?,?,?,?)',
                        [$u['UserId'], $f['title'], $f['full_name'], $f['phone'], $f['country'], $f['city'], $f['street'], $f['postal'], $makeDefault ? 1 : 0]);
                }
            });
            flash('success', $aid > 0 ? 'Address updated.' : 'Address added.');
            redirect('customer/addresses.php');
        }
        $editId = $aid;
    }
}

// خواندن فهرست آدرس‌ها و آدرس در حال ویرایش
$list = db_all('SELECT * FROM Addresses WHERE UserId = ? ORDER BY IsDefault DESC, AddressId', [$u['UserId']]);
$edit = null;
foreach ($list as $a) { if ((int) $a['AddressId'] === $editId) $edit = $a; }
$v = function ($k, $col) use ($edit) { return isset($_POST[$k]) ? e($_POST[$k]) : e($edit[$col] ?? ''); };

panel_begin('customer', 'addresses', 'My Addresses');
?>
<?php /* کارت‌های آدرس */ ?>
<div class="glass-card p-4 mb-4">
    <h1 class="h4 mb-3">My addresses</h1>
    <?php if (!$list): ?><p class="text-secondary">You have not saved any address yet.</p><?php endif; ?>
    <div class="row g-3">
    <?php foreach ($list as $a): ?>
        <div class="col-md-6"><div class="inset p-3 h-100">
            <div class="d-flex justify-content-between"><strong><?= e($a['Title']) ?></strong><?= (int) $a['IsDefault'] ? '<span class="badge bg-success">Default</span>' : '' ?></div>
            <p class="mb-1 mt-2"><?= e($a['FullName']) ?> · <?= e($a['Phone']) ?></p>
            <p class="text-secondary small"><?= e($a['Street']) ?>, <?= e($a['City']) ?>, <?= e($a['Country']) ?> <?= e($a['PostalCode']) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $a['AddressId'] ?>#form">Edit</a>
                <?php if (!(int) $a['IsDefault']): ?>
                <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="default"><input type="hidden" name="address_id" value="<?= (int) $a['AddressId'] ?>"><button class="btn btn-sm btn-outline-success">Make default</button></form>
                <?php endif; ?>
                <form method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="address_id" value="<?= (int) $a['AddressId'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this address?">Delete</button></form>
            </div>
        </div></div>
    <?php endforeach; ?>
    </div>
</div>

<?php /* فرم افزودن و ویرایش */ ?>
<div class="glass-card p-4" id="form">
    <h2 class="h5 mb-3"><?= $edit ? 'Edit address' : 'Add a new address' ?></h2>
    <form method="post" class="row g-3" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="address_id" value="<?= $edit ? (int) $edit['AddressId'] : 0 ?>">
<?php /* ساخت فیلدهای متنی کوتاه */ ?>
        <?php
        $fields = [['title', 'Title', 'title', 'col-md-4'], ['full_name', 'Receiver name', 'FullName', 'col-md-4'], ['phone', 'Phone', 'Phone', 'col-md-4'],
                   ['country', 'Country', 'Country', 'col-md-4'], ['city', 'City', 'City', 'col-md-4'], ['postal_code', 'Postal code', 'PostalCode', 'col-md-4']];
        foreach ($fields as [$name, $label, $col, $cls]): $col = $col === 'title' ? 'Title' : $col; ?>
            <div class="<?= $cls ?>"><label class="form-label" for="f_<?= $name ?>"><?= $label ?></label>
                <input id="f_<?= $name ?>" name="<?= $name ?>" class="form-control <?= isset($errors[$name]) ? 'is-invalid' : '' ?>" value="<?= $v($name, $col) ?>" maxlength="120"><?= field_error($errors, $name) ?></div>
        <?php endforeach; ?>
        <div class="col-12"><label class="form-label" for="f_street">Address</label><textarea id="f_street" name="street" rows="3" maxlength="300" class="form-control <?= isset($errors['street']) ? 'is-invalid' : '' ?>"><?= $v('street', 'Street') ?></textarea><?= field_error($errors, 'street') ?></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDef" <?= ($edit && (int) $edit['IsDefault']) || post('is_default') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="isDef">Use as my default address</label></div></div>
        <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Update address' : 'Add address' ?></button> <?php if ($edit): ?><a class="btn btn-link" href="<?= e(url('customer/addresses.php')) ?>">Cancel</a><?php endif; ?></div>
    </form>
</div>
<?php panel_end();
