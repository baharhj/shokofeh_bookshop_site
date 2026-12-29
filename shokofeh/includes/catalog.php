<?php
declare(strict_types=1);

/* =====================================================================
   کوئری‌های کاتالوگ (همه‌ی قیمت‌ها و امتیازها از نمای vw_ProductCatalog می‌آیند)
   ===================================================================== */

// تبدیل متن‌های دیتابیس به نوع‌های درست PHP
function catalog_normalize(array $r): array
{
    $r['ProductId']      = (int) $r['ProductId'];
    $r['SellerId']       = (int) $r['SellerId'];
    $r['CategoryId']     = (int) $r['CategoryId'];
    $r['Price']          = (float) $r['Price'];
    $r['EffectivePrice'] = (float) $r['EffectivePrice'];
    $r['HasDiscount']    = (int) $r['HasDiscount'] === 1;
    $r['Stock']          = (int) $r['Stock'];
    $r['LowStockThreshold'] = (int) $r['LowStockThreshold'];
    $r['AvgRating']      = (float) $r['AvgRating'];
    $r['ReviewCount']    = (int) $r['ReviewCount'];
    $r['SoldCount']      = (int) $r['SoldCount'];
    return $r;
}

// گزینه‌های مرتب‌سازی: کلید => عنوان و ORDER BY
function catalog_sorts(): array
{
    // پرفروش = سفارش‌های واقعی؛ محبوب = نظرها و علاقه‌مندی‌های واقعی
    $sold  = "(SELECT COALESCE(SUM(oi.Quantity),0) FROM OrderItems oi WHERE oi.ProductId = v.ProductId AND oi.Status <> 'cancelled')";
    $saves = '(SELECT COUNT(*) FROM WishlistItems wi WHERE wi.ProductId = v.ProductId)';
    return [
        'newest'      => ['Newest',             'CreatedAt DESC'],
        'bestselling' => ['Best selling',       "$sold DESC"],
        'popular'     => ['Most popular',       "(ReviewCount + $saves) DESC, AvgRating DESC"],
        'views'       => ['Most viewed',        'ViewCount DESC'],
        'rating'      => ['Top rated',          'AvgRating DESC, ReviewCount DESC'],
        'price_asc'   => ['Price: low to high', 'EffectivePrice ASC'],
        'price_desc'  => ['Price: high to low', 'EffectivePrice DESC'],
    ];
}

/**
 * جستجو، فیلتر، مرتب‌سازی و صفحه‌بندی کتاب‌های منتشرشده.
 * فیلترها: q, category (slug), language, publisher, min, max, in_stock, discounted
 */
// جستجو، فیلتر، مرتب‌سازی و صفحه‌بندی کتاب‌های منتشرشده
function catalog_search(array $f, int $page, int $perPage): array
{
    $where  = ['IsDeleted = 0', 'IsPublished = 1'];
    $params = [];

    // جستجوی متن در عنوان، نویسنده و ناشر
    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $where[] = '(Title LIKE ? OR Author LIKE ? OR Publisher LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    // فیلترهای دقیق: دسته، زبان، ناشر
    foreach (['category' => 'CategorySlug', 'language' => 'Language', 'publisher' => 'Publisher'] as $key => $column) {
        if (!empty($f[$key])) {
            $where[]  = "$column = ?";
            $params[] = (string) $f[$key];
        }
    }
    // فیلتر بازه‌ی قیمت، موجودی و تخفیف
    if (isset($f['min']) && is_numeric($f['min'])) {
        $where[] = 'EffectivePrice >= ?';
        $params[] = (float) $f['min'];
    }
    if (isset($f['max']) && is_numeric($f['max'])) {
        $where[] = 'EffectivePrice <= ?';
        $params[] = (float) $f['max'];
    }
    if (!empty($f['in_stock'])) {
        $where[] = 'Stock > 0';
    }
    if (!empty($f['discounted'])) {
        $where[] = 'HasDiscount = 1';
    }

    // ترتیب فقط از فهرست ثابت انتخاب می‌شود (امن در برابر SQL Injection)
    $sorts = catalog_sorts();
    $order = $sorts[$f['sort'] ?? 'newest'][1] ?? $sorts['newest'][1];
    $w = implode(' AND ', $where);

    // شمردن نتیجه‌ها و سپس گرفتن یک صفحه
    $total  = (int) db_val("SELECT COUNT(*) FROM vw_ProductCatalog v WHERE $w", $params);
    $pg     = paginate($total, $page, $perPage);
    $offset = (int) $pg['offset'];
    $limit  = max(1, $perPage);
    $rows = db_all("SELECT * FROM vw_ProductCatalog v WHERE $w ORDER BY $order, ProductId DESC LIMIT $limit OFFSET $offset", $params);
    return ['items' => array_map('catalog_normalize', $rows), 'pager' => $pg];
}

/** مقدارهای بدون تکرار یک ستون قابل فیلتر، برای منوهای فیلتر */
// مقدارهای منوهای فیلتر (فقط ستون‌های مجاز)
function catalog_values(string $column): array
{
    if (!in_array($column, ['Language', 'Publisher'], true)) {
        return [];
    }
    return array_column(db_all("SELECT DISTINCT $column AS V FROM vw_ProductCatalog WHERE IsDeleted = 0 AND IsPublished = 1 AND $column IS NOT NULL ORDER BY $column"), 'V');
}

// خواندن یک کتاب با شناسه
function catalog_get(int $id, bool $publishedOnly = true): ?array
{
    $sql = 'SELECT * FROM vw_ProductCatalog WHERE ProductId = ? AND IsDeleted = 0' . ($publishedOnly ? ' AND IsPublished = 1' : '');
    $r = db_one($sql, [$id]);
    return $r ? catalog_normalize($r) : null;
}

/** کتاب‌های یک بخش صفحه‌ی اصلی (home_section_types را ببینید). هیچ داده‌ی ساختگی نمایش داده نمی‌شود. */
// کتاب‌های یک بخش صفحه‌ی اصلی (تازه‌ها، تخفیف‌دارها، پرفروش‌ها و ...)
function catalog_section(string $type, int $n = 4): array
{
    $sorts = catalog_sorts();
    $where = 'IsDeleted = 0 AND IsPublished = 1';
    $order = $sorts['newest'][1];
    if ($type === 'deals') {
        $where .= ' AND HasDiscount = 1 AND Stock > 0';
    } elseif ($type === 'bestselling') {
        $order = $sorts['bestselling'][1];
        $where .= " AND EXISTS (SELECT 1 FROM OrderItems oi WHERE oi.ProductId = v.ProductId AND oi.Status <> 'cancelled')";
    } elseif ($type === 'featured') {
        $where .= ' AND IsFeatured = 1';
    } elseif ($type === 'viewed') {
        $order = $sorts['views'][1];
        $where .= ' AND ViewCount > 0';
    } elseif ($type === 'popular') {
        $order = $sorts['popular'][1];
        $where .= ' AND (ReviewCount > 0 OR EXISTS (SELECT 1 FROM WishlistItems wi WHERE wi.ProductId = v.ProductId))';
    }
    $n = max(1, min(24, $n));
    return array_map('catalog_normalize', db_all("SELECT * FROM vw_ProductCatalog v WHERE $where ORDER BY $order, ProductId DESC LIMIT $n"));
}

// کتاب‌های دیگر همان دسته
function catalog_related(array $product, int $n = 4): array
{
    $n = max(1, min(12, $n));
    $rows = db_all(
        'SELECT * FROM vw_ProductCatalog
         WHERE IsDeleted = 0 AND IsPublished = 1 AND CategoryId = ? AND ProductId <> ?
         ORDER BY SoldCount DESC, ProductId DESC LIMIT ' . $n,
        [$product['CategoryId'], $product['ProductId']]
    );
    return array_map('catalog_normalize', $rows);
}

// همه‌ی دسته‌های فعال (در هر درخواست یک بار)
function categories_all(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db_all('SELECT CategoryId, Name, Slug, Description FROM Categories WHERE IsActive = 1 ORDER BY SortOrder, Name');
    }
    return $cache;
}

// پیدا کردن دسته با نام آن در آدرس (slug)
function category_by_slug(string $slug): ?array
{
    foreach (categories_all() as $c) {
        if ($c['Slug'] === $slug) {
            return $c;
        }
    }
    return null;
}

// تعداد کتاب‌های هر دسته
function category_counts(): array
{
    $rows = db_all('SELECT CategoryId, COUNT(*) AS N FROM vw_ProductCatalog WHERE IsDeleted = 0 AND IsPublished = 1 GROUP BY CategoryId');
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['CategoryId']] = (int) $r['N'];
    }
    return $out;
}

/** تکمیل خودکار سریع برای جستجوی سربرگ */
// پیشنهادهای جعبه‌ی جستجوی زنده
function catalog_autocomplete(string $q, int $n = 6): array
{
    $like = '%' . like_escape($q) . '%';
    $n = max(1, min(10, $n));
    $rows = db_all(
        'SELECT ProductId, Title, Author, EffectivePrice, ImagePath FROM vw_ProductCatalog
         WHERE IsDeleted = 0 AND IsPublished = 1 AND (Title LIKE ? OR Author LIKE ?)
         ORDER BY SoldCount DESC, Title LIMIT ' . $n,
        [$like, $like]
    );
    return array_map(fn($r) => [
        'id' => (int) $r['ProductId'], 'title' => $r['Title'], 'author' => $r['Author'],
        'price' => money($r['EffectivePrice']), 'image' => image_url($r['ImagePath']),
        'url' => url('product-details.php?id=' . (int) $r['ProductId']),
    ], $rows);
}

/** ساخت آدرس عمومی از مسیر ذخیره‌شده‌ی عکس (images/... یا uploads/...) */
// آدرس عمومی عکس کتاب، با عکس پیش‌فرض
function image_url(?string $path): string
{
    return url($path ?: 'images/purplebook.jpg');
}

// متن و رنگ وضعیت موجودی
function stock_info(array $p): array
{
    if ($p['Stock'] <= 0) {
        return ['label' => 'Out of Stock', 'class' => 'text-danger', 'badge' => 'bg-danger'];
    }
    if ($p['Stock'] <= $p['LowStockThreshold']) {
        return ['label' => 'Only ' . $p['Stock'] . ' left', 'class' => 'text-warning', 'badge' => 'bg-warning text-dark'];
    }
    return ['label' => 'In Stock', 'class' => 'text-success', 'badge' => 'bg-success'];
}

/* ---------- نظرها ---------- */

// نظرهای یک کتاب
function product_reviews(int $productId, int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    return db_all(
        'SELECT r.ReviewId, r.Rating, r.Comment, r.CreatedAt, u.FirstName, u.LastName
         FROM Reviews r JOIN Users u ON u.UserId = r.UserId
         WHERE r.ProductId = ? ORDER BY r.CreatedAt DESC LIMIT ' . $limit,
        [$productId]
    );
}

// آخرین نظرهای متنی برای صفحه‌ی اصلی
function latest_reviews(int $n = 9): array
{
    $n = max(1, min(30, $n));
    return db_all(
        'SELECT r.Rating, r.Comment, r.CreatedAt, u.FirstName, u.LastName, p.ProductId, p.Title,
                COALESCE((SELECT ImagePath FROM ProductImages i WHERE i.ProductId = p.ProductId ORDER BY i.IsPrimary DESC, i.SortOrder LIMIT 1), \'images/purplebook.jpg\') AS ImagePath
         FROM Reviews r
         JOIN Users u ON u.UserId = r.UserId
         JOIN Products p ON p.ProductId = r.ProductId AND p.IsDeleted = 0
         WHERE r.Comment IS NOT NULL AND CHAR_LENGTH(r.Comment) > 0
         ORDER BY r.CreatedAt DESC LIMIT ' . $n
    );
}

/** مشتری فقط بعد از سفارشِ تحویل‌شده‌ای که آن کتاب را دارد می‌تواند نظر بدهد. */
// فقط مشتری‌ای که سفارشش تحویل شده می‌تواند نظر بدهد
function can_review(int $userId, int $productId): bool
{
    return (bool) db_val(
        'SELECT 1 FROM OrderItems oi JOIN Orders o ON o.OrderId = oi.OrderId
         WHERE o.UserId = ? AND oi.ProductId = ? AND oi.Status = \'delivered\' LIMIT 1',
        [$userId, $productId]
    );
}

// ثبت یا ویرایش نظر
function save_review(int $userId, int $productId, int $rating, string $comment): ?string
{
    if ($rating < 1 || $rating > 5) return 'Please choose a rating from 1 to 5.';
    if (mb_strlen($comment) > 1000) return 'Your review is too long (max 1000 characters).';
    if (!can_review($userId, $productId)) return 'You can review a book after your order containing it has been delivered.';
    $exists = db_val('SELECT 1 FROM Reviews WHERE UserId = ? AND ProductId = ?', [$userId, $productId]);
    if ($exists) {
        db_exec('UPDATE Reviews SET Rating = ?, Comment = ?, CreatedAt = NOW() WHERE UserId = ? AND ProductId = ?',
            [$rating, $comment !== '' ? $comment : null, $userId, $productId]);
    } else {
        db_exec('INSERT INTO Reviews (ProductId, UserId, Rating, Comment) VALUES (?, ?, ?, ?)',
            [$productId, $userId, $rating, $comment !== '' ? $comment : null]);
    }
    return null;
}

/* ---------- علاقه‌مندی‌ها ---------- */

// شناسه‌ی فهرست علاقه‌مندی کاربر (اگر نباشد ساخته می‌شود)
function wishlist_id(int $userId): int
{
    $id = db_val('SELECT WishlistId FROM Wishlists WHERE UserId = ?', [$userId]);
    if ($id) {
        return (int) $id;
    }
    return db_insert('INSERT INTO Wishlists (UserId) VALUES (?)', [$userId]);
}

// شناسه‌ی کتاب‌های علاقه‌مندی کاربر فعلی
function wishlist_ids(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $u = current_user();
    if (!$u || $u['RoleName'] !== 'customer') {
        return $cache = [];
    }
    $rows = db_all('SELECT wi.ProductId FROM WishlistItems wi JOIN Wishlists w ON w.WishlistId = wi.WishlistId WHERE w.UserId = ?', [$u['UserId']]);
    return $cache = array_map(fn($r) => (int) $r['ProductId'], $rows);
}

// فهرست کامل علاقه‌مندی همراه مشخصات کتاب
function wishlist_items(int $userId): array
{
    $rows = db_all(
        'SELECT c.* FROM WishlistItems wi
         JOIN Wishlists w ON w.WishlistId = wi.WishlistId
         JOIN vw_ProductCatalog c ON c.ProductId = wi.ProductId
         WHERE w.UserId = ? AND c.IsDeleted = 0 ORDER BY wi.AddedAt DESC',
        [$userId]
    );
    return array_map('catalog_normalize', $rows);
}

/** تغییر وضعیت؛ اگر کتاب اکنون در فهرست باشد true برمی‌گرداند. */
// افزودن به علاقه‌مندی یا حذف از آن
function wishlist_toggle(int $userId, int $productId): bool
{
    if (!catalog_get($productId)) {
        throw new InvalidArgumentException('Book not found.');
    }
    $wid = wishlist_id($userId);
    $n = db_exec('DELETE FROM WishlistItems WHERE WishlistId = ? AND ProductId = ?', [$wid, $productId]);
    if ($n > 0) {
        return false;
    }
    db_exec('INSERT INTO WishlistItems (WishlistId, ProductId) VALUES (?, ?)', [$wid, $productId]);
    return true;
}
