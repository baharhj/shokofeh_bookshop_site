<?php
require __DIR__ . '/includes/init.php';

// دسته‌ها و گزینه‌های مرتب‌سازی
$cats = categories_all();
$sorts = catalog_sorts();

// به خاطر سپردن ترتیب انتخابی در کوکی
// کوکی سلیقه (نه ورود): ترتیب انتخابی بازدیدکننده ۳۰ روز نگه داشته می‌شود.
$savedSort = isset($_COOKIE['shk_sort']) && is_string($_COOKIE['shk_sort']) && isset($sorts[$_COOKIE['shk_sort']]) ? $_COOKIE['shk_sort'] : 'newest';
if (isset($sorts[get('sort')]) && get('sort') !== $savedSort) {
    setcookie('shk_sort', get('sort'), ['expires' => time() + 30 * 86400, 'path' => base_url() . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
}

// خواندن و تمیز کردن فیلترهای داخل آدرس
$filters = [
    'q'          => mb_substr(get('q'), 0, 80),
    'category'   => get('category'),
    'sort'       => isset($sorts[get('sort')]) ? get('sort') : $savedSort,
    'language'   => mb_substr(get('language'), 0, 40),
    'publisher'  => mb_substr(get('publisher'), 0, 150),
    'min'        => is_numeric(get('min')) ? get('min') : '',
    'max'        => is_numeric(get('max')) ? get('max') : '',
    'in_stock'   => get('in_stock') === '1' ? '1' : '',
    'discounted' => get('discounted') === '1' ? '1' : '',
];
$activeCat = $filters['category'] !== '' ? category_by_slug($filters['category']) : null;
if ($filters['category'] !== '' && !$activeCat) {
    $filters['category'] = '';
}

// جستجو در کاتالوگ همراه صفحه‌بندی
$result = catalog_search($filters, max(1, get_int('page', 1)), (int) setting('per_page'));
$items  = $result['items'];
$pager  = $result['pager'];

$pageTitle = $activeCat ? $activeCat['Name'] : 'All Books';
$activeNav = 'books';
require __DIR__ . '/includes/header.php';
?>
<?php /* بنر صفحه */ ?>
<div class="page-hero"><div class="container-xxl">
    <h1><?= e($activeCat['Name'] ?? 'All Books') ?></h1>
    <p><?= $filters['q'] !== '' ? 'Search results for “' . e($filters['q']) . '”' : e($activeCat['Description'] ?? 'Browse every book in our store.') ?></p>
</div></div>

<section class="section">
    <div class="container-xxl">
        <div class="row g-4">
<?php /* پنل فیلتر */ ?>
            <div class="col-lg-3 filters-col">
                <button class="btn btn-glass d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterPanel"><i class="bi bi-funnel me-1"></i> Filters</button>
                <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filterPanel" aria-label="Filters">
                    <div class="offcanvas-header"><h2 class="h5 mb-0">Filters</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterPanel" aria-label="Close"></button></div>
                    <div class="offcanvas-body d-block p-0">
                        <form method="get" class="glass-card filters">
                            <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
                            <label class="form-label" for="fq">Search</label>
                            <input id="fq" type="search" name="q" class="form-control mb-3" value="<?= e($filters['q']) ?>" placeholder="Title, author, publisher" maxlength="80">
                            <label class="form-label" for="fc">Category</label>
                            <select id="fc" name="category" class="form-select mb-3"><option value="">All categories</option>
                                <?php foreach ($cats as $c): ?><option value="<?= e($c['Slug']) ?>" <?= $filters['category'] === $c['Slug'] ? 'selected' : '' ?>><?= e($c['Name']) ?></option><?php endforeach; ?></select>
<?php /* فهرست زبان‌ها و ناشرها */ ?>
                            <?php foreach (['language' => ['Language', 'Any language', catalog_values('Language')], 'publisher' => ['Publisher', 'Any publisher', catalog_values('Publisher')]] as $name => [$label, $any, $values]): ?>
                                <label class="form-label" for="f_<?= $name ?>"><?= $label ?></label>
                                <select id="f_<?= $name ?>" name="<?= $name ?>" class="form-select mb-3"><option value=""><?= $any ?></option>
                                    <?php foreach ($values as $v): ?><option value="<?= e($v) ?>" <?= $filters[$name] === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
                            <?php endforeach; ?>
<?php /* بازه‌ی قیمت و چک‌باکس‌ها */ ?>
                            <span class="form-label d-block">Price range</span>
                            <div class="row g-2 mb-3">
                                <div class="col-6"><input type="number" step="0.01" min="0" name="min" class="form-control" placeholder="Min" aria-label="Minimum price" value="<?= e($filters['min']) ?>"></div>
                                <div class="col-6"><input type="number" step="0.01" min="0" name="max" class="form-control" placeholder="Max" aria-label="Maximum price" value="<?= e($filters['max']) ?>"></div>
                            </div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="in_stock" value="1" id="fStock" <?= $filters['in_stock'] ? 'checked' : '' ?>><label class="form-check-label" for="fStock">In stock only</label></div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="discounted" value="1" id="fDisc" <?= $filters['discounted'] ? 'checked' : '' ?>><label class="form-check-label" for="fDisc">On sale</label></div>
                            <button class="btn btn-primary w-100" type="submit">Apply</button>
                            <a class="btn btn-link w-100 mt-1" href="<?= e(url('products.php')) ?>">Reset</a>
                        </form>
                    </div>
                </div>
            </div>

<?php /* تعداد نتیجه و منوی مرتب‌سازی */ ?>
            <div class="col-lg-9">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <span class="text-secondary"><?= (int) $pager['total'] ?> book<?= $pager['total'] === 1 ? '' : 's' ?> found</span>
                    <form method="get" class="d-flex align-items-center gap-2">
                        <?php foreach (['q', 'category', 'language', 'publisher', 'min', 'max', 'in_stock', 'discounted'] as $k): if ($filters[$k] !== ''): ?>
                            <input type="hidden" name="<?= $k ?>" value="<?= e($filters[$k]) ?>">
                        <?php endif; endforeach; ?>
                        <label class="small text-secondary text-nowrap" for="sortSel">Sort by</label>
                        <select id="sortSel" name="sort" class="form-select form-select-sm" data-autosubmit>
                            <?php foreach ($sorts as $key => [$label]): ?><option value="<?= $key ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                        <noscript><button class="btn btn-sm btn-primary">Go</button></noscript>
                    </form>
                </div>

<?php /* شبکه‌ی کتاب‌ها یا پیام «چیزی پیدا نشد» */ ?>
                <?php if (!$items): ?>
                    <div class="glass-card"><?= empty_state('bi-search', 'No books found', 'Try a different search or remove some filters.', 'products.php', 'Show all books') ?></div>
                <?php else: ?>
                    <div class="row g-3 g-lg-4"><?php foreach ($items as $p) { echo book_card($p); } ?></div>
                    <?= pagination_html($pager, $filters) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
