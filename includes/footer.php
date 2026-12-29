<?php
// داده‌های مورد نیاز پاورقی
$me    = current_user();
$cats  = categories_all();
$store = setting('store_name');
?>
</main>

<?php /* پاورقی سایت: درباره، لینک‌های سریع، دسته‌ها و راه‌های تماس */ ?>
<footer class="site-footer">
    <div class="container-xxl">
        <div class="row g-4">
            <div class="col-lg-4">
                <h2 class="footer-logo"><?= e($store) ?></h2>
                <p><?= e(setting('store_tagline')) ?></p>
                <div class="d-flex gap-3 fs-5">
                    <?php if (setting('instagram_url') !== ''): ?><a href="<?= e(setting('instagram_url')) ?>" rel="noopener" target="_blank" aria-label="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
                    <?php if (setting('telegram_url') !== ''): ?><a href="<?= e(setting('telegram_url')) ?>" rel="noopener" target="_blank" aria-label="Telegram"><i class="bi bi-telegram"></i></a><?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h3>Quick links</h3>
                <ul>
                    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(url('products.php')) ?>">All books</a></li>
                    <?php foreach (menu_items() as $m): ?><li><a href="<?= e(link_url($m['Url'])) ?>"><?= e($m['Label']) ?></a></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h3>Categories</h3>
                <ul><?php foreach ($cats as $c): ?><li><a href="<?= e(url('products.php?category=' . rawurlencode($c['Slug']))) ?>"><?= e($c['Name']) ?></a></li><?php endforeach; ?></ul>
            </div>
            <div class="col-lg-3">
                <h3>Contact us</h3>
                <ul>
                    <li><i class="bi bi-geo-alt me-2"></i><?= e(setting('store_address')) ?></li>
                    <li><i class="bi bi-envelope me-2"></i><a href="mailto:<?= e(setting('store_email')) ?>"><?= e(setting('store_email')) ?></a></li>
                    <li><i class="bi bi-telephone me-2"></i><?= e(setting('store_phone')) ?></li>
                </ul>
            </div>
        </div>
        <hr>
<?php /* خط حق نشر */ ?>
        <p class="text-center mb-0 small">© <?= date('Y') ?> <?= e($store) ?>. All rights reserved.</p>
    </div>
</footer>

<?php /* دکمه‌ی برگشت به بالا */ ?>
<button id="backToTop" type="button" class="btn btn-primary btn-icon" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

<?php if (!$me): ?>
<?php /* پنجره‌ی ورود و ثبت‌نام (فقط برای مهمان) */ ?>
<div class="modal fade" id="loginModal" tabindex="-1" aria-label="Login or register">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <ul class="nav nav-pills gap-2" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#loginTab" type="button" role="tab">Login</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#registerTab" type="button" role="tab">Register</button></li>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="loginTab" role="tabpanel"><?php render_login_form('', 'mlf'); ?></div>
                    <div class="tab-pane fade" id="registerTab" role="tabpanel"><?php render_register_form([], 'mrf'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php /* پنجره‌ی نمای سریع کتاب (جاوااسکریپت پرش می‌کند) */ ?>
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="modalTitle">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header"><h2 class="h5 mb-0" id="modalTitle">Book</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5"><img id="modalImage" class="detail-cover" src="<?= e(url('images/purplebook.jpg')) ?>" alt="" loading="lazy"></div>
                    <div class="col-md-7">
                        <span class="badge bg-primary mb-2" id="modalCategory"></span>
                        <p class="h4 text-primary" id="modalPrice"></p>
                        <p class="mb-1"><strong>Author:</strong> <span id="modalAuthor"></span></p>
                        <p class="mb-1"><strong>Publisher:</strong> <span id="modalPublisher"></span></p>
                        <p class="mb-1"><strong>Pages:</strong> <span id="modalPages"></span></p>
                        <p class="mb-1"><strong>Language:</strong> <span id="modalLanguage"></span></p>
                        <p class="mb-1"><strong>Rating:</strong> <span id="modalRating"></span></p>
                        <p class="mb-2"><strong>Status:</strong> <span id="modalStock" class="badge bg-success"></span></p>
                        <p id="modalDescription"></p>
                        <?php if (may_shop()): ?>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <div class="quantity-control">
                                <button type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                                <input id="qty" type="number" value="1" min="1" max="<?= (int) setting('max_qty_per_item') ?>" aria-label="Quantity">
                                <button type="button" data-qty-step="1" aria-label="Increase">+</button>
                            </div>
                            <button type="button" class="btn btn-primary" id="modalAddCart"><i class="bi bi-bag-plus"></i> Add to cart</button>
                            <button type="button" class="btn btn-glass btn-icon" id="modalWishlist" aria-label="Wishlist"><i class="bi bi-heart"></i></button>
                        </div>
                        <?php endif; ?>
                        <a id="modalDetails" href="<?= e(url('products.php')) ?>" class="d-inline-block mt-3">View full details →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (may_shop()): ?>
<?php /* پنل کناری سبد خرید (جاوااسکریپت پرش می‌کند) */ ?>
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas" aria-label="Shopping cart">
    <div class="offcanvas-header"><h2 class="h5 mb-0"><i class="bi bi-bag me-2"></i>Shopping cart</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body" id="cartItems"><div class="skeleton mb-3" style="height:80px"></div><div class="skeleton" style="height:80px"></div></div>
    <div class="p-3 border-top">
        <div class="d-flex justify-content-between mb-2"><strong>Total</strong><strong id="cartTotal"><?= e(money(0)) ?></strong></div>
        <a href="<?= e(url('checkout.php')) ?>" class="btn btn-primary w-100">Continue to checkout</a>
    </div>
</div>
<?php /* پنل کناری علاقه‌مندی‌ها */ ?>
<div class="offcanvas offcanvas-end" tabindex="-1" id="wishlistSidebar" aria-label="Wishlist">
    <div class="offcanvas-header"><h2 class="h5 mb-0"><i class="bi bi-heart me-2"></i>My wishlist</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body" id="wishlistItems"><div class="empty-state"><i class="bi bi-heart"></i><p>Your wishlist is empty.</p></div></div>
</div>
<?php endif; ?>

<?php /* فایل‌های جاوااسکریپت */ ?>
<script src="<?= e(asset('bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
