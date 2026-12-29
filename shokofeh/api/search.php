<?php
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

/* درخواست GET ?q= پیشنهادهای جستجوی زنده را می‌دهد. */
// متن جستجو (حداقل ۲ حرف)
$q = mb_substr(get('q'), 0, 80);
api_ok('', ['results' => mb_strlen($q) < 2 ? [] : catalog_autocomplete($q, 6)]);
