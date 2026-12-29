<?php
declare(strict_types=1);

/* ارسال ایمیل: ثبت در لاگ (توسعه)، تابع mail()‎ در PHP، یا SMTP با STARTTLS/SSL و ورود */

// ارسال ایمیل با روش تنظیم‌شده
function send_mail(string $to, string $subject, string $body): bool
{
    // حذف کاراکتر خط جدید برای جلوگیری از تزریق هدر
    $to = str_replace(["\r", "\n"], '', $to);
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    $transport = (string) cfg('mail.transport', 'log');
    $from = (string) cfg('mail.from');
    // هدرهای ایمیل (سازگار با UTF-8)
    $headers = [
        'From: =?UTF-8?B?' . base64_encode((string) cfg('mail.from_name', 'Shokofeh')) . '?= <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    try {
        // ارسال با سرور SMTP
        if ($transport === 'smtp') {
            smtp_send((array) cfg('mail.smtp', []), $from, $to, array_merge(["To: <$to>", "Subject: $encodedSubject", 'Date: ' . date('r')], $headers), $body);
            return true;
        }
        // ارسال با تابع mail()‎ در PHP
        if ($transport === 'mail') {
            return mail($to, $encodedSubject, chunk_split(base64_encode($body)), implode("\r\n", $headers));
        }
    } catch (Throwable $e) {
        log_error('Mail to ' . $to . ' failed: ' . $e->getMessage());
        return false;
    }
    // حالت پیش‌فرض: نوشتن ایمیل در فایل لاگ
    @file_put_contents(ROOT_PATH . '/storage/logs/mail.log',
        '[' . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\n$body\n" . str_repeat('-', 60) . "\n", FILE_APPEND | LOCK_EX);
    return false;
}

// کلاینت ساده‌ی SMTP
function smtp_send(array $c, string $from, string $to, array $headers, string $body): void
{
    $enc = (string) ($c['encryption'] ?? 'tls');
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . ($c['host'] ?? '') . ':' . (int) ($c['port'] ?? 587);
    // باز کردن اتصال
    $fp = stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) {
        throw new RuntimeException("SMTP connection failed: $errstr");
    }
    stream_set_timeout($fp, 15);
    // فرستادن یک دستور و بررسی کد پاسخ سرور
    $talk = function (?string $command, string $expect) use ($fp): void {
        if ($command !== null) {
            fwrite($fp, $command . "\r\n");
        }
        do {
            $line = fgets($fp, 1024);
            if ($line === false) {
                throw new RuntimeException('SMTP server closed the connection.');
            }
        } while (isset($line[3]) && $line[3] === '-');
        if (!str_starts_with($line, $expect)) {
            throw new RuntimeException('SMTP error: ' . trim($line));
        }
    };
    // سلام اولیه به سرور
    $talk(null, '220');
    $talk('EHLO localhost', '250');
    // رفتن به اتصال رمزنگاری‌شده
    if ($enc === 'tls') {
        $talk('STARTTLS', '220');
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('SMTP TLS negotiation failed.');
        }
        $talk('EHLO localhost', '250');
    }
    // ورود به سرور
    if (($c['username'] ?? '') !== '') {
        $talk('AUTH LOGIN', '334');
        $talk(base64_encode((string) $c['username']), '334');
        $talk(base64_encode((string) ($c['password'] ?? '')), '235');
    }
    // فرستنده، گیرنده و متن پیام
    $talk("MAIL FROM:<$from>", '250');
    $talk("RCPT TO:<$to>", '25');
    $talk('DATA', '354');
    $talk(implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body)) . '.', '250');
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
}
