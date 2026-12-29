<?php
declare(strict_types=1);

/**
 * اتصال PDO به MySQL / MariaDB (درایور pdo_mysql)، دیتابیسی که همراه XAMPP است.
 * همه‌ی کوئری‌های پروژه از prepared statement با پارامتر استفاده می‌کنند.
 */
// یک اتصال مشترک به دیتابیس برمی‌گرداند (بار اول ساخته می‌شود)
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // اگر درایور MySQL نصب نباشد با پیام واضح متوقف شود
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException(
            'The PHP extension "pdo_mysql" is not loaded. In XAMPP it is enabled by default; '
            . 'otherwise enable extension=pdo_mysql in php.ini and restart Apache.'
        );
    }

    // ساختن رشته‌ی اتصال (DSN) از روی تنظیمات
    $c   = cfg('db', []);
    $dsn = 'mysql:host=' . ($c['host'] ?? '127.0.0.1')
         . ';port=' . (int) ($c['port'] ?? 3306)
         . ';dbname=' . ($c['database'] ?? 'shokofeh')
         . ';charset=' . ($c['charset'] ?? 'utf8mb4');   // متن فارسی و یونیکد درست ذخیره شود

    // اتصال: خطاها به صورت استثنا، ردیف‌ها با نام ستون، و prepared statement واقعی
    try {
        $pdo = new PDO($dsn, (string) ($c['username'] ?? 'root'), (string) ($c['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statement واقعی و نوع‌های عددی اصلی
            PDO::ATTR_TIMEOUT            => 10,
            // تعداد rowCount در UPDATE = ردیف‌های پیداشده (مثل SQL Server)، نه فقط ردیف‌هایی که مقدارشان عوض شده.
            // کد سبد خرید به این تکیه دارد (اگر UPDATE صفر ردیف داشت، INSERT می‌کند).
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]);
        // منطقه‌ی زمانی MySQL با PHP یکی شود
        // تابع‌های NOW() / CURRENT_TIMESTAMP همان منطقه‌ی زمانی PHP (app.timezone) را استفاده کنند
        // تا زمان تخفیف و انقضای توکن در PHP و MySQL یکی باشد.
        $pdo->exec("SET time_zone = " . $pdo->quote(date('P')));
    // اگر اتصال شکست خورد: جزئیات ثبت شود و کاربر فقط پیام امن ببیند
    } catch (PDOException $e) {
        // جزئیات اتصال هرگز به بازدیدکننده نشان داده نشود.
        log_error($e);
        throw new RuntimeException(cfg('app.debug')
            ? 'Cannot connect to MySQL: ' . $e->getMessage()
            : 'The store is temporarily unavailable (database connection failed).');
    }
    return $pdo;
}

/** خروجی @return array<int,array<string,mixed>> */
// اجرای SELECT و برگرداندن همه‌ی ردیف‌ها
function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st->fetchAll();
}

// اجرای SELECT و برگرداندن اولین ردیف یا null
function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    $row = $st->fetch();
    $st->closeCursor();
    return $row === false ? null : $row;
}

// اجرای SELECT و برگرداندن یک مقدار (اولین ستون اولین ردیف)
function db_val(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    $v = $st->fetchColumn();
    $st->closeCursor();
    return $v === false ? null : $v;
}

/** اجرای INSERT/UPDATE/DELETE و برگرداندن تعداد ردیف‌ها */
// اجرای INSERT/UPDATE/DELETE و برگرداندن تعداد ردیف‌های تغییرکرده
function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    $n = $st->rowCount();
    $st->closeCursor();
    return $n;
}

/**
 * اجرای INSERT و برگرداندن شناسه‌ی AUTO_INCREMENT جدید
 */
// اجرای INSERT و برگرداندن شناسه‌ی رکورد جدید
function db_insert(string $sql, array $params = []): int
{
    $pdo = db();
    $st  = $pdo->prepare($sql);
    $st->execute(array_values($params));
    $st->closeCursor();
    return (int) $pdo->lastInsertId();
}

/** اجرای یک تابع داخل تراکنش SQL؛ با هر خطا برگشت می‌خورد. فراخوانی تو در تو ممکن است. */
// اجرای چند کوئری در یک تراکنش: یا همه انجام می‌شوند یا هیچ‌کدام
function db_transaction(callable $fn)
{
    static $depth = 0;
    $pdo = db();
    // فراخوانی بیرونی تراکنش را شروع می‌کند و فراخوانی‌های داخلی savepoint می‌سازند
    $depth === 0 ? $pdo->beginTransaction() : $pdo->exec("SAVEPOINT sp$depth");
    $depth++;
    // انجام کار و در بیرونی‌ترین سطح، ثبت نهایی (commit)
    try {
        $result = $fn();
        $depth--;
        if ($depth === 0) {
            $pdo->commit();
        }
        return $result;
    // با هر خطا تغییرات برگردانده و خطا دوباره پرتاب می‌شود
    } catch (Throwable $e) {
        $depth--;
        if ($pdo->inTransaction()) {
            $depth === 0 ? $pdo->rollBack() : $pdo->exec("ROLLBACK TO SAVEPOINT sp$depth");
        }
        throw $e;
    }
}

/** ساخت جانگهدارهای «?,?,?» برای فهرست IN (...) */
// ساختن علامت‌های «?,?,?» برای IN در SQL
function placeholders(int $n): string
{
    return implode(',', array_fill(0, max(1, $n), '?'));
}
