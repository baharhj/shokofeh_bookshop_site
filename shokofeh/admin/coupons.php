<?php
require __DIR__ . '/../includes/init.php';
// مدیر: مدیریت کدهای تخفیف
$u = require_role('admin');

$errors = [];
// پردازش روشن/خاموش کردن یا ذخیره
if (is_post()) {
    csrf_verify();
    $cid = post_int('id');
    if (post('action') === 'toggle') {
        db_exec('UPDATE Coupons SET IsActive = 1 - IsActive WHERE CouponId = ?', [$cid]);
        flash('success', 'Coupon updated.');
        redirect('admin/coupons.php');
    }
    // خواندن و اعتبارسنجی فیلدها
    $code = strtoupper(post('code')); $type = post('type'); $value = post('value'); $min = post('min_order', '0') ?: '0'; $max = post('max_uses');
    $start = post('starts'); $end = post('expires');
    if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) $errors['code'] = '3-40 Latin letters, numbers, - or _.';
    elseif (db_val('SELECT 1 FROM Coupons WHERE Code = ? AND CouponId <> ?', [$code, $cid])) $errors['code'] = 'This code already exists.';
    if (!in_array($type, ['percent', 'fixed'], true)) $errors['type'] = 'Choose a type.';
    if (!is_numeric($value) || (float) $value <= 0 || ($type === 'percent' && (float) $value > 100) || (float) $value > 999999) $errors['value'] = 'Enter a valid value (percent: up to 100).';
    if (!is_numeric($min) || (float) $min < 0) $errors['min_order'] = 'Enter 0 or more.';
    if ($max !== '' && !preg_match('/^[1-9]\d{0,6}$/', $max)) $errors['max_uses'] = 'Enter a whole number or leave empty.';
    if (($start !== '' && !strtotime($start)) || ($end !== '' && !strtotime($end))) $errors['expires'] = 'Invalid date.';
    elseif ($start !== '' && $end !== '' && strtotime($end) < strtotime($start)) $errors['expires'] = 'The end must be after the start.';
    if (!$errors) {
        // ویرایش یا افزودن کد
        $d = fn($s) => $s === '' ? null : date('Y-m-d H:i:s', strtotime($s));
        $vals = [$code, post('description') !== '' ? mb_substr(post('description'), 0, 200) : null, $type, round((float) $value, 2), round((float) $min, 2), $max !== '' ? (int) $max : null, $d($start), $d($end)];
        if ($cid > 0) {
            db_exec('UPDATE Coupons SET Code=?, Description=?, DiscountType=?, DiscountValue=?, MinOrderAmount=?, MaxUses=?, StartsAt=?, ExpiresAt=? WHERE CouponId = ?', [...$vals, $cid]);
        } else {
            db_insert('INSERT INTO Coupons (Code, Description, DiscountType, DiscountValue, MinOrderAmount, MaxUses, StartsAt, ExpiresAt) VALUES (?,?,?,?,?,?,?,?)', $vals);
        }
        flash('success', 'Coupon saved.');
        redirect('admin/coupons.php');
    }
}
// خواندن کدها و کد در حال ویرایش
$rows = db_all('SELECT * FROM Coupons ORDER BY CouponId DESC');
$edit = null;
foreach ($rows as $r) { if ((int) $r['CouponId'] === (is_post() ? post_int('id') : get_int('edit'))) $edit = $r; }
panel_begin('admin', 'coupons', 'Discount codes');
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <h1 class="h4 mb-3">Discount codes</h1>
    <p class="text-secondary small">Sale prices on single books are set by each seller.</p>
    <?php if (!$rows) { echo empty_state('bi-percent', 'No discount codes', 'Create the first one below.'); } else { ?>
<?php /* جدول کدها */ ?>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Code</th><th>Discount</th><th>Min. order</th><th>Used</th><th>Ends</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $cid = (int) $r['CouponId']; ?>
        <tr><td><code><?= e($r['Code']) ?></code></td><td><?= $r['DiscountType'] === 'percent' ? e((float) $r['DiscountValue'] . '%') : e(money($r['DiscountValue'])) ?></td><td><?= e(money($r['MinOrderAmount'])) ?></td>
            <td><?= (int) $r['UsedCount'] ?><?= $r['MaxUses'] !== null ? ' / ' . (int) $r['MaxUses'] : '' ?></td><td><?= $r['ExpiresAt'] ? e(fmt_date($r['ExpiresAt'])) : '—' ?></td>
            <td><?= (int) $r['IsActive'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Off</span>' ?></td>
            <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $cid ?>#form">Edit</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $cid ?>"><button class="btn btn-sm btn-outline-secondary"><?= (int) $r['IsActive'] ? 'Turn off' : 'Turn on' ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php } ?>
</div>
<div class="glass-card p-3 p-md-4" id="form">
    <h2 class="h5 mb-3"><?= $edit ? 'Edit code' : 'New code' ?></h2>
<?php /* فرم افزودن و ویرایش */ ?>
    <form method="post" class="row g-3 m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($edit['CouponId'] ?? 0) ?>">
        <?= form_field('code', 'Code', ['col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['Code'] ?? '', 'attrs' => 'required maxlength="40"']) ?>
        <?= form_field('type', 'Type', ['type' => 'select', 'col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['DiscountType'] ?? 'percent', 'options' => ['percent' => 'Percent', 'fixed' => 'Fixed amount']]) ?>
        <?= form_field('value', 'Value', ['type' => 'number', 'col' => 'col-md-4', 'errors' => $errors, 'value' => $edit['DiscountValue'] ?? '', 'attrs' => 'step="0.01" min="0.01" required']) ?>
        <?= form_field('min_order', 'Minimum order', ['type' => 'number', 'col' => 'col-md-3', 'errors' => $errors, 'value' => $edit['MinOrderAmount'] ?? '0', 'attrs' => 'step="0.01" min="0"']) ?>
        <?= form_field('max_uses', 'Usage limit (empty = none)', ['col' => 'col-md-3', 'errors' => $errors, 'value' => $edit['MaxUses'] ?? '', 'attrs' => 'inputmode="numeric"']) ?>
        <?= form_field('starts', 'Starts', ['type' => 'datetime-local', 'col' => 'col-md-3', 'value' => dt_local($edit['StartsAt'] ?? null)]) ?>
        <?= form_field('expires', 'Ends', ['type' => 'datetime-local', 'col' => 'col-md-3', 'errors' => $errors, 'value' => dt_local($edit['ExpiresAt'] ?? null)]) ?>
        <?= form_field('description', 'Note', ['value' => $edit['Description'] ?? '', 'attrs' => 'maxlength="200"']) ?>
        <div class="col-12"><button class="btn btn-primary">Save code</button> <?php if ($edit): ?><a class="btn btn-link" href="<?= e(url('admin/coupons.php')) ?>">Cancel</a><?php endif; ?></div>
    </form>
</div>
<?php panel_end();
