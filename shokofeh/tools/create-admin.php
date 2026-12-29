<?php
/* فقط از خط فرمان:  php tools/create-admin.php email@example.com First Last   (رمز را می‌پرسد) */
// اجرا از مرورگر ممنوع است
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/init.php';

// خواندن و اعتبارسنجی ورودی‌های خط فرمان
[, $email, $first, $last] = array_pad($argv, 4, '');
if (!v_email($email) || !v_len($first, 2, 60) || !v_len($last, 2, 60)) {
    fwrite(STDERR, "Usage: php tools/create-admin.php email@example.com FirstName LastName\n");
    exit(1);
}
// پرسیدن رمز
echo 'Password (8+ characters, letters and numbers): ';
$pass = rtrim((string) fgets(STDIN), "\r\n");
if ($msg = v_password($pass)) {
    fwrite(STDERR, $msg . "\n");
    exit(1);
}
// ایمیل تکراری مجاز نیست
if (db_val('SELECT 1 FROM Users WHERE Email = ?', [strtolower($email)])) {
    fwrite(STDERR, "That email is already in use.\n");
    exit(1);
}
// ساخت مدیر
db_insert('INSERT INTO Users (RoleId, FirstName, LastName, Email, PasswordHash) VALUES (3, ?, ?, ?, ?)',
    [$first, $last, strtolower($email), password_hash($pass, PASSWORD_DEFAULT)]);
echo "Administrator created.\n";
