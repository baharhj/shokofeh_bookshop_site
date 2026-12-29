<?php
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

// فقط POST
if (!is_post()) {
    api_error('Method not allowed.', 405);
}
// اعتبارسنجی و ذخیره‌ی پیام
$in = api_input();
csrf_verify();
$errors = contact_submit($in);
if ($errors) {
    api_error('Please fix the highlighted fields.', 422, ['errors' => $errors]);
}
api_ok('Thank you! Your message was received.', [], 201);
