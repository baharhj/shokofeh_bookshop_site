<?php
require __DIR__ . '/../includes/init.php';
// فقط فروشنده‌ها
$u = require_role('seller');
$sid = $u['SellerId'];

// ذخیره یا حذف تخفیف روی کتاب‌های خود فروشنده
if (is_post()) {
    csrf_verify();
    $pid = post_int('product_id');
    $p = db_one('SELECT ProductId, Title, Price FROM Products WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0', [$pid, $sid]);
    if (!$p) {
        flash('danger', 'Book not found.');
    } elseif (post('action') === 'clear') {
        db_exec('UPDATE Products SET DiscountPrice = NULL, DiscountStart = NULL, DiscountEnd = NULL, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ?', [$pid, $sid]);
        flash('success', 'Discount removed from "' . $p['Title'] . '".');
    } else {
        // اعتبارسنجی قیمت و تاریخ‌ها
        $price = post('discount_price'); $start = post('start'); $end = post('end');
        $ts = fn($s) => $s === '' ? null : strtotime($s);
        $err = null;
        if (!is_numeric($price) || (float) $price < 0) $err = 'Enter a valid discount price.';
        elseif ((float) $price >= (float) $p['Price']) $err = 'The discount price must be lower than the normal price (' . money($p['Price']) . ').';
        elseif (($start !== '' && $ts($start) === false) || ($end !== '' && $ts($end) === false)) $err = 'Please enter valid dates.';
        elseif ($start !== '' && $end !== '' && $ts($end) < $ts($start)) $err = 'The end date must be after the start date.';
        if ($err) {
            flash('danger', $err);
        } else {
            db_exec('UPDATE Products SET DiscountPrice = ?, DiscountStart = ?, DiscountEnd = ?, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ?',
                [round((float) $price, 2), $start !== '' ? date('Y-m-d H:i:s', $ts($start)) : null, $end !== '' ? date('Y-m-d H:i:s', $ts($end)) : null, $pid, $sid]);
            flash('success', 'Discount saved for "' . $p['Title'] . '".');
        }
    }
    redirect('seller/discounts.php');
}

// خواندن کتاب‌های فروشنده
$rows = db_all('SELECT v.ProductId, v.Title, v.Price, v.DiscountPrice, v.DiscountStart, v.DiscountEnd, v.HasDiscount
                FROM vw_ProductCatalog v WHERE v.SellerId = ? AND v.IsDeleted = 0 ORDER BY v.HasDiscount DESC, v.Title', [$sid]);
$active = array_filter($rows, fn($r) => (int) $r['HasDiscount'] === 1);
panel_begin('seller', 'discounts', 'Discounts');
?>
<?php /* تخفیف‌های فعال */ ?>
<div class="glass-card p-3 p-md-4 mb-4"><h1 class="h4 mb-3">Discounted books (<?= count($active) ?> active)</h1>
    <?php if (!$active): ?><p class="text-secondary mb-0">No discount is active right now.</p><?php endif; ?>
    <?php foreach ($active as $r): ?>
        <div class="d-flex flex-wrap justify-content-between gap-2 border-bottom py-2"><span><strong><?= e($r['Title']) ?></strong> — <del><?= e(money($r['Price'])) ?></del> <?= e(money($r['DiscountPrice'])) ?></span>
        <small class="text-secondary"><?= $r['DiscountEnd'] ? 'until ' . e(fmt_date($r['DiscountEnd'], true)) : 'no end date' ?></small></div>
    <?php endforeach; ?>
</div>
<?php /* برای هر کتاب یک فرم تخفیف */ ?>
<div class="glass-card p-3 p-md-4"><h2 class="h5">Set or change a discount</h2>
    <p class="text-secondary">Leave the dates empty for an offer that starts now and never ends. Customers see the sale price automatically while the offer is running.</p><hr>
    <?php foreach ($rows as $r): ?>
        <form method="post" class="row g-2 align-items-end border-bottom pb-3 mb-3"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $r['ProductId'] ?>">
            <div class="col-sm-6 col-xl-3"><strong><?= e($r['Title']) ?></strong><br><small class="text-secondary">Price <?= e(money($r['Price'])) ?></small></div>
            <div class="col-sm-6 col-xl-2"><label class="form-label small mb-0">Sale price</label><input aria-label="Sale price" name="discount_price" type="number" step="0.01" min="0" class="form-control form-control-sm" value="<?= $r['DiscountPrice'] !== null ? e(number_format((float) $r['DiscountPrice'], 2, '.', '')) : '' ?>" required></div>
            <div class="col-sm-6 col-xl-3"><label class="form-label small mb-0">Starts</label><input aria-label="Starts" name="start" type="datetime-local" class="form-control form-control-sm" value="<?= e(dt_local($r['DiscountStart'])) ?>"></div>
            <div class="col-sm-6 col-xl-3"><label class="form-label small mb-0">Ends</label><input aria-label="Ends" name="end" type="datetime-local" class="form-control form-control-sm" value="<?= e(dt_local($r['DiscountEnd'])) ?>"></div>
            <div class="col-sm-6 col-xl-1 d-flex gap-1"><button class="btn btn-sm btn-primary">Save</button>
                <?php if ($r['DiscountPrice'] !== null): ?><button class="btn btn-sm btn-outline-danger" name="action" value="clear" formnovalidate title="Remove discount"><i class="bi bi-x-lg"></i></button><?php endif; ?></div>
        </form>
    <?php endforeach; ?>
</div>
<?php panel_end();
