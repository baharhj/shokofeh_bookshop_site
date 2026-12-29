<?php
require __DIR__ . '/includes/init.php';

// فقط خریدار می‌تواند سفارش دهد و باید وارد شده باشد
if (!may_shop()) {
    render_error_page(403, 'Customers only', 'This account cannot place orders. Please use a customer account.');
}
$me = require_login();          // مهمان به صفحه‌ی ورود می‌رود و بعد به اینجا برمی‌گردد

$errors = [];
$orderError = null;

// پردازش فرم‌های ارسال‌شده
if (is_post()) {
    csrf_verify();
    $action = post('action');

    // اعمال کد تخفیف
    if ($action === 'apply_coupon') {
        $s = cart_summary();
        [$c, $err] = coupon_check(post('coupon'), $s['subtotal_cents']);
        if ($c) { $_SESSION['coupon'] = $c['Code']; flash('success', 'Coupon "' . $c['Code'] . '" applied.'); }
        else    { flash('danger', $err); }
        redirect('checkout.php');
    }
    // حذف کد تخفیف
    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        redirect('checkout.php');
    }

    // ثبت سفارش
    if ($action === 'place_order') {
        // گرفتن مشخصات ارسال
        $ship = [
            'full_name'   => post('full_name'),
            'phone'       => post('phone'),
            'country'     => post('country'),
            'city'        => post('city'),
            // اعتبارسنجی هر فیلد
            'postal_code' => post('postal_code'),
            'address'     => post('address'),
            'address_id'  => 0,
        ];
        if (!v_len($ship['full_name'], 3, 120))   $errors['full_name'] = 'Please enter your full name.';
        if (!v_phone($ship['phone']))             $errors['phone'] = 'Please enter a valid phone number.';
        if (!v_len($ship['country'], 2, 80))      $errors['country'] = 'Please enter the country.';
        if (!v_len($ship['city'], 2, 80))         $errors['city'] = 'Please enter the city.';
        if (!v_len($ship['postal_code'], 3, 20))  $errors['postal_code'] = 'Please enter the ZIP / postal code.';
        if (!v_len($ship['address'], 8, 300))     $errors['address'] = 'Please enter the full address (at least 8 characters).';
        // اعتبارسنجی روش پرداخت
        $method = post('payment_method');
        if (!isset(payment_gateways()[$method])) $errors['payment_method'] = 'Choose a payment method.';

        // همه‌چیز درست است: در صورت نیاز آدرس ذخیره شود
        if (!$errors) {
            // شناسه‌ی آدرس فقط وقتی پذیرفته می‌شود که متعلق به همین کاربر باشد
            $aid = post_int('saved_address');
            if ($aid > 0 && db_val('SELECT 1 FROM Addresses WHERE AddressId = ? AND UserId = ?', [$aid, $me['UserId']])) {
                $ship['address_id'] = $aid;
            } elseif (post('save_address') === '1') {
                $isFirst = !db_val('SELECT 1 FROM Addresses WHERE UserId = ?', [$me['UserId']]);
                $ship['address_id'] = db_insert(
                    'INSERT INTO Addresses (UserId, Title, FullName, Phone, Country, City, Street, PostalCode, IsDefault) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$me['UserId'], 'Address ' . date('Y-m-d'), $ship['full_name'], $ship['phone'], $ship['country'], $ship['city'], $ship['address'], $ship['postal_code'], $isFirst ? 1 : 0]
                );
            }
            // ساخت سفارش؛ اگر موجودی یا پرداخت مشکل داشت پیام نشان داده می‌شود
            try {
                $res = place_order($me['UserId'], $ship, $method, $_SESSION['coupon'] ?? null);
                redirect('order-success.php?id=' . $res['order_id']);
            } catch (OrderException $e) {
                $orderError = $e->getMessage();
            }
        }
    }
}

// داده‌های لازم برای نمایش صفحه
$cart = cart_summary();
$addresses = db_all('SELECT * FROM Addresses WHERE UserId = ? ORDER BY IsDefault DESC, AddressId', [$me['UserId']]);
$def = $addresses[0] ?? null;
// حفظ مقدارهای تایپ‌شده، یا استفاده از آدرس پیش‌فرض
$val = function (string $k, string $fallback = '') use ($def) {
    if (isset($_POST[$k])) return e((string) $_POST[$k]);
    return e($fallback);
};

$pageTitle = 'Checkout';
$noIndex = true;
require __DIR__ . '/includes/header.php';
?>
<?php /* بنر عنوان صفحه */ ?>
<div class="page-hero"><div class="container-xxl"><h1>Checkout</h1><p>Complete your order.</p></div></div>

<section class="section">
    <div class="container-xxl">
<?php /* پیام خطا یا اعلام خالی بودن سبد */ ?>
        <?php if ($orderError): ?><div class="alert alert-danger"><?= e($orderError) ?> <a href="<?= e(url('products.php')) ?>">Continue shopping</a></div><?php endif; ?>
        <?php if (!$cart['lines']): ?>
            <div class="glass-card p-5 text-center">
                <i class="bi bi-bag-x fs-1 text-secondary"></i>
                <h4 class="mt-3">Your cart is empty</h4>
                <a class="btn btn-primary mt-2" href="<?= e(url('products.php')) ?>">Browse books</a>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
<?php /* فرم مشخصات ارسال */ ?>
                <form method="post" id="checkoutForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="place_order">
                    <div class="glass-card p-4 mb-4">
                        <h2 class="h4 mb-3">Delivery details</h2>
                        <?php if ($addresses): ?>
                            <div class="mb-3">
<?php /* انتخاب از آدرس‌های ذخیره‌شده */ ?>
                                <label class="form-label" for="savedAddress">Use a saved address</label>
                                <select class="form-select" id="savedAddress" name="saved_address">
                                    <option value="0">— Enter a new address —</option>
                                    <?php foreach ($addresses as $a): ?>
                                        <option value="<?= (int) $a['AddressId'] ?>" data-name="<?= e($a['FullName']) ?>" data-phone="<?= e($a['Phone']) ?>" data-country="<?= e($a['Country']) ?>" data-city="<?= e($a['City']) ?>" data-postal="<?= e($a['PostalCode']) ?>" data-street="<?= e($a['Street']) ?>"
                                            <?= (isset($_POST['saved_address']) ? post_int('saved_address') === (int) $a['AddressId'] : (int) $a['IsDefault'] === 1) ? 'selected' : '' ?>><?= e($a['Title'] . ' — ' . $a['City']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
<?php /* فیلدهای ارسال */ ?>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="co_full_name">Full Name</label>
                                <input type="text" id="co_full_name" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" value="<?= $val('full_name', $def['FullName'] ?? $me['FullName']) ?>" maxlength="120" required>
                                <?= field_error($errors, 'full_name') ?></div>
                            <div class="col-md-6"><label class="form-label" for="co_email">Email</label>
                                <input id="co_email" type="email" class="form-control" value="<?= e($me['Email']) ?>" disabled></div>
                            <div class="col-md-6"><label class="form-label" for="co_phone">Phone Number</label>
                                <input type="text" id="co_phone" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= $val('phone', $def['Phone'] ?? ($me['Phone'] ?? '')) ?>" maxlength="25" required>
                                <?= field_error($errors, 'phone') ?></div>
                            <div class="col-md-6"><label class="form-label" for="co_country">Country</label>
                                <input type="text" id="co_country" name="country" class="form-control <?= isset($errors['country']) ? 'is-invalid' : '' ?>" value="<?= $val('country', $def['Country'] ?? '') ?>" maxlength="80" required>
                                <?= field_error($errors, 'country') ?></div>
                            <div class="col-md-6"><label class="form-label" for="co_city">City</label>
                                <input type="text" id="co_city" name="city" class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>" value="<?= $val('city', $def['City'] ?? '') ?>" maxlength="80" required>
                                <?= field_error($errors, 'city') ?></div>
                            <div class="col-md-6"><label class="form-label" for="co_postal_code">ZIP Code</label>
                                <input type="text" id="co_postal_code" name="postal_code" class="form-control <?= isset($errors['postal_code']) ? 'is-invalid' : '' ?>" value="<?= $val('postal_code', $def['PostalCode'] ?? '') ?>" maxlength="20" required>
                                <?= field_error($errors, 'postal_code') ?></div>
                            <div class="col-12"><label class="form-label" for="co_address">Address</label>
                                <textarea id="co_address" name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" rows="3" maxlength="300" required><?= $val('address', $def['Street'] ?? '') ?></textarea>
                                <?= field_error($errors, 'address') ?></div>
                            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddr" <?= post('save_address') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="saveAddr">Save this address for next time</label></div></div>
                        </div>
                    </div>

<?php /* انتخاب روش پرداخت */ ?>
                    <div class="glass-card p-4">
                        <h2 class="h4 mb-3">Payment</h2>
                        <?php $first = array_key_first(payment_gateways()); foreach (payment_gateways() as $key => $g): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="pay_<?= $key ?>" value="<?= $key ?>" <?= post('payment_method', (string) $first) === $key ? 'checked' : '' ?>>
                            <label class="form-check-label" for="pay_<?= $key ?>"><strong><?= e($g->label()) ?></strong><?php if ($key === 'test'): ?> <span class="badge bg-warning text-dark">SIMULATED</span><?php endif; ?><br><small class="text-secondary"><?= e($g->description()) ?></small></label>
                        </div>
                        <?php endforeach; ?>
                        <?= field_error($errors, 'payment_method') ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-3 mt-4 d-lg-none">Place Order</button>
                </form>
            </div>

<?php /* ستون خلاصه‌ی سفارش */ ?>
            <div class="col-lg-4">
                <div class="glass-card p-4 sticky-summary">
                    <h2 class="h4 mb-3">Order summary</h2>
<?php /* کتاب‌های داخل سبد */ ?>
                    <?php foreach ($cart['lines'] as $l): ?>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?= e($l['image']) ?>" alt="" class="thumb me-3">
                            <div class="flex-grow-1 min-w-0"><h6 class="mb-1"><?= e($l['title']) ?></h6><small><?= (int) $l['qty'] ?> × <?= e($l['unit']) ?></small></div>
                            <strong><?= e($l['line']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <hr>
<?php /* فرم کد تخفیف */ ?>
                    <form method="post" class="mb-3">
                        <?= csrf_field() ?>
                        <?php if ($cart['coupon']): ?>
                            <input type="hidden" name="action" value="remove_coupon">
                            <div class="d-flex justify-content-between align-items-center"><span class="badge bg-success">Coupon <?= e($cart['coupon']) ?></span><button class="btn btn-sm btn-link text-danger">Remove</button></div>
                        <?php else: ?>
                            <input type="hidden" name="action" value="apply_coupon">
                            <div class="input-group"><input name="coupon" aria-label="Coupon code" class="form-control" placeholder="Coupon code" maxlength="40"><button class="btn btn-outline-primary">Apply</button></div>
                        <?php endif; ?>
                    </form>
<?php /* جمع، تخفیف، ارسال، مالیات و مبلغ نهایی */ ?>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><strong><?= e($cart['subtotal']) ?></strong></div>
                    <?php if ($cart['discount_cents'] > 0): ?><div class="d-flex justify-content-between mt-2 text-success"><span>Discount</span><strong>−<?= e($cart['discount']) ?></strong></div><?php endif; ?>
                    <div class="d-flex justify-content-between mt-2"><span>Shipping</span><strong><?= e($cart['shipping']) ?></strong></div>
                    <div class="d-flex justify-content-between mt-2"><span>Tax (<?= (int) round((float) setting('tax_rate') * 100) ?>%)</span><strong><?= e($cart['tax']) ?></strong></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5"><strong>Total</strong><strong><?= e($cart['total']) ?></strong></div>
                    <button type="submit" form="checkoutForm" class="btn btn-primary w-100 py-3 mt-4 d-none d-lg-block">Place Order</button>
                    <p class="small text-secondary mt-2 mb-0">Amounts are calculated on the server from current prices.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
