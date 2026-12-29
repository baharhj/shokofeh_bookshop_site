<?php
declare(strict_types=1);

/**
 * آپلود امن عکس: محدودیت حجم، نوع واقعی فایل (finfo)، فایل باید واقعا عکس باشد،
 * عکس دوباره ساخته می‌شود (کد پنهان و متادیتا حذف می‌شود)، نام تصادفی و پسوند انتخابی سرور،
 * ذخیره در ‎/uploads که اسکریپت در آن اجرا نمی‌شود.
 * 
 * @return array{path:?string,error:?string}
 */
// بررسی و ذخیره‌ی عکس آپلودشده
function handle_image_upload(array $file, string $folder, int $maxSide = 1200): array
{
    $fail = fn(string $m) => ['path' => null, 'error' => $m];
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    // انتخاب نکردن فایل خطا نیست
    if ($code === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    $max = (int) cfg('uploads.max_bytes', 2097152);
    $tooBig = 'The image must be smaller than ' . round($max / 1048576, 1) . ' MB.';
    // خطاهای آپلود و محدودیت حجم
    if (!is_int($code) || $code !== UPLOAD_ERR_OK) {
        return $fail($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE ? $tooBig : 'The image could not be uploaded.');
    }
    if (!is_uploaded_file($file['tmp_name']) || $file['size'] <= 0 || $file['size'] > $max) {
        return $fail($tooBig);
    }
    // فقط عکس واقعی پذیرفته شود: نوع فایل، پسوند و ابعاد
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $info = @getimagesize($file['tmp_name']);
    if (!isset($allowed[$mime]) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || $info === false) {
        return $fail('Only JPG, PNG, WEBP or GIF images are allowed.');
    }
    if ($info[0] * $info[1] > 30_000_000) {
        return $fail('The image dimensions are too large.');
    }
    // ساختن پوشه‌ی مقصد
    $dir = ROOT_PATH . '/uploads/' . basename($folder);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return $fail('The upload folder is not writable.');
    }
    // نام فایل تصادفی که سرور انتخاب می‌کند
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $target = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return $fail('The image could not be saved. Check folder permissions on /uploads.');
    }
    // ساخت دوباره‌ی عکس (محتوای پنهان حذف می‌شود) و کوچک کردن عکس‌های بزرگ
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string) file_get_contents($target));
        if (!$img) {
            @unlink($target);
            return $fail('The image file is damaged.');
        }
        if (max(imagesx($img), imagesy($img)) > $maxSide) {
            $ratio = $maxSide / max(imagesx($img), imagesy($img));
            $img = imagescale($img, max(1, (int) (imagesx($img) * $ratio)), max(1, (int) (imagesy($img) * $ratio)));
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        match ($allowed[$mime]) {
            'jpg'  => imagejpeg($img, $target, 85),
            'png'  => imagepng($img, $target, 8),
            'webp' => imagewebp($img, $target, 85),
            'gif'  => imagegif($img, $target),
        };
    }
    return ['path' => 'uploads/' . basename($folder) . '/' . $name, 'error' => null];
}

/** حذف عکس آپلودشده (هرگز عکس‌های همراه پروژه را حذف نمی‌کند) */
// فقط فایل‌هایی که خود برنامه آپلود کرده حذف شوند
function delete_uploaded_image(?string $path): void
{
    if ($path && preg_match('#^uploads/(products|avatars|banners)/[a-f0-9]{24}\.(jpg|png|webp|gif)$#', $path)) {
        @unlink(ROOT_PATH . '/' . $path);
    }
}
