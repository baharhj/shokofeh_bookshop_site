<?php
declare(strict_types=1);

/* ساخت، ویرایش و حذف کتاب. در پنل فروشنده، پنل مدیر و API استفاده می‌شود. */

/**
 * @param array      $in       فیلدهای خام فرم
 * @param array|null $current  ردیف فعلی Products (null = کتاب جدید)؛ مالکیت را باید فراخواننده بررسی کند
 * @return array{0:?int,1:array<string,string>} [شناسه‌ی کتاب، خطاهای فیلدها]
 */
// اعتبارسنجی و ذخیره‌ی کتاب جدید یا ویرایش‌شده
function product_save(array $in, array $file, int $sellerId, ?array $current): array
{
    // خواندن فیلدهای فرم
    $s = fn(string $k, string $def = '') => is_string($in[$k] ?? null) ? trim($in[$k]) : $def;
    $d = [
        'title' => $s('title'), 'author' => $s('author'), 'publisher' => $s('publisher'), 'language' => $s('language', 'English'),
        'description' => $s('description'), 'category' => (int) $s('category_id'),
        'pages' => $s('pages'), 'price' => $s('price'), 'stock' => $s('stock'), 'low' => $s('low_stock', '5'),
        'published' => $s('is_published') === '1' ? 1 : 0,
    ];
    $err = [];
    // اعتبارسنجی هر فیلد
    if (!v_len($d['title'], 1, 200))  $err['title'] = 'Title is required (max 200 characters).';
    if (!v_len($d['author'], 1, 150)) $err['author'] = 'Author is required (max 150 characters).';
    if (mb_strlen($d['publisher']) > 150) $err['publisher'] = 'Publisher is too long.';
    if (!v_len($d['language'], 2, 40)) $err['language'] = 'Language is required.';
    if (mb_strlen($d['description']) > 2000) $err['description'] = 'Description is too long (max 2000).';
    if (!db_val('SELECT 1 FROM Categories WHERE CategoryId = ? AND IsActive = 1', [$d['category']])) $err['category_id'] = 'Choose a category.';
    if ($d['pages'] !== '' && !preg_match('/^[1-9]\d{0,4}$/', $d['pages'])) $err['pages'] = 'Pages must be a whole number.';
    if (!is_numeric($d['price']) || (float) $d['price'] < 0 || (float) $d['price'] > 99999999) $err['price'] = 'Enter a valid price.';
    if (!preg_match('/^\d{1,6}$/', $d['stock'])) $err['stock'] = 'Stock must be a whole number (0 or more).';
    if (!preg_match('/^\d{1,4}$/', $d['low'])) $err['low_stock'] = 'Enter a whole number.';
    // قیمت باید از تخفیف فعال بیشتر بماند
    if ($current && !$err && $current['DiscountPrice'] !== null && (float) $current['DiscountPrice'] >= (float) $d['price']) {
        $err['price'] = 'The price must stay above the current discount price (' . money($current['DiscountPrice']) . '). Remove the discount first.';
    }
    if ($err) {
        return [null, $err];
    }
    // پردازش عکس جلد آپلودشده
    $img = handle_image_upload($file, 'products');
    if ($img['error']) {
        return [null, ['image' => $img['error']]];
    }
    $remove = $s('remove_image') === '1';

    $pages = $d['pages'] !== '' ? (int) $d['pages'] : null;
    $oldImages = [];
    try {
        // ذخیره‌ی کتاب و عکس در یک تراکنش
        $pid = db_transaction(function () use ($current, $sellerId, $d, $pages, $img, $remove, &$oldImages) {
            $fields = [$d['category'], $d['title'], $d['author'], $d['publisher'] ?: null, $pages, $d['language'], $d['description'] ?: null,
                round((float) $d['price'], 2), (int) $d['stock'], (int) $d['low'], $d['published']];
            // ویرایش کتاب موجود (فقط کتاب خود مالک) یا ساخت کتاب جدید
            if ($current) {
                db_exec('UPDATE Products SET CategoryId=?, Title=?, Author=?, Publisher=?, Pages=?, Language=?, Description=?, Price=?, Stock=?, LowStockThreshold=?, IsPublished=?, UpdatedAt=NOW()
                         WHERE ProductId = ? AND SellerId = ?', [...$fields, $current['ProductId'], $sellerId]);
                $pid = (int) $current['ProductId'];
            } else {
                $pid = db_insert('INSERT INTO Products (CategoryId, Title, Author, Publisher, Pages, Language, Description, Price, Stock, LowStockThreshold, IsPublished, SellerId)
                                  VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [...$fields, $sellerId]);
            }
            // جایگزینی یا حذف رکورد عکس قبلی
            if ($img['path'] || $remove) {
                $oldImages = array_column(db_all('SELECT ImagePath FROM ProductImages WHERE ProductId = ?', [$pid]), 'ImagePath');
                db_exec('DELETE FROM ProductImages WHERE ProductId = ?', [$pid]);
            }
            if ($img['path']) {
                db_exec('INSERT INTO ProductImages (ProductId, ImagePath, IsPrimary, SortOrder) VALUES (?, ?, 1, 0)', [$pid, $img['path']]);
            }
            return $pid;
        });
    // اگر ذخیره شکست خورد، فایل آپلودشده پاک شود
    } catch (Throwable $e) {
        delete_uploaded_image($img['path']);         // فایل بی‌صاحب باقی نماند
        throw $e;
    }
    // حذف فایل‌های قدیمی بعد از موفقیت
    foreach ($oldImages as $old) {
        delete_uploaded_image((string) $old);
    }
    return [$pid, []];
}

/** حذف نرم: سفارش‌های قبلی هنوز به کتاب اشاره می‌کنند. */
// کتاب پنهان می‌شود و پاک نمی‌شود تا سفارش‌های قبلی سالم بمانند
function product_delete(int $productId, int $sellerId): bool
{
    return db_transaction(function () use ($productId, $sellerId) {
        if (db_exec('UPDATE Products SET IsDeleted = 1, IsPublished = 0, UpdatedAt = NOW() WHERE ProductId = ? AND SellerId = ? AND IsDeleted = 0', [$productId, $sellerId]) !== 1) {
            return false;
        }
        db_exec('DELETE FROM CartItems WHERE ProductId = ?', [$productId]);
        db_exec('DELETE FROM WishlistItems WHERE ProductId = ?', [$productId]);
        return true;
    });
}
