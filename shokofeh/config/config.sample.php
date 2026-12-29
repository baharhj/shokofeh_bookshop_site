<?php
/**
 * این فایل را با نام config.local.php کپی و نسخه‌ی کپی را ویرایش کنید.
 * پیش‌فرض‌ها روی نصب تازه‌ی XAMPP کار می‌کنند (کاربر root و رمز خالی).
 */
return [
    // تنظیمات برنامه
    'app' => [
        'name'     => 'Shokofeh',
        // مقدار true جزئیات فنی خطا را نشان می‌دهد. روی سرور واقعی false بماند.
        'debug'    => false,
        // آدرس کامل سایت، مثلا 'https://www.example.com' یا 'http://localhost/shokofeh'
        // روی سرور واقعی الزامی است: لینک بازیابی رمز از روی آن ساخته می‌شود.
        'url'      => '',
        // خالی بگذارید تا زیرپوشه خودکار تشخیص داده شود.
        'base_url' => '',
        'timezone' => 'Asia/Tehran',
        // کلید یک‌بارمصرف برای ساخت اولین مدیر از سرور راه دور (admin/setup.php)
        'setup_key' => '',
    ],

    // اتصال دیتابیس
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'shokofeh',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    // روش‌های پرداخت
    'payment' => [
        // فقط درگاه آزمایشی و پرداخت هنگام تحویل وجود دارد. includes/payment.php را ببینید.
        'allow_test' => true,
        'allow_cod'  => true,
    ],

    // ارسال ایمیل
    'mail' => [
        // مقدار 'log' = ارسال نشود و پیام در storage/logs/mail.log نوشته شود
        // مقدار 'smtp' = ارسال با سرور SMTP پایین
        // مقدار 'mail' = تابع mail()‎ در PHP
        'transport' => 'log',
        'from'      => 'no-reply@example.com',
        'from_name' => 'Shokofeh',
        'smtp' => [
            'host'       => '',
            'port'       => 587,
            'encryption' => 'tls',   // مقدار 'tls' (STARTTLS)، 'ssl' یا '' (بدون رمزنگاری)
            'username'   => '',
            'password'   => '',
        ],
    ],

    // محدودیت حجم آپلود
    'uploads' => [
        'max_bytes' => 2 * 1024 * 1024,
    ],

    // مدت نشست ورود
    'session' => [
        'idle_timeout'  => 7200,   // ثانیه‌ی بی‌کاری
        'remember_days' => 30,     // مدت اعتبار کوکی «مرا به خاطر بسپار»
    ],

    // مقدارهای فروشگاه را بعدا می‌توان از مدیریت > تنظیمات تغییر داد.
    // مقدارهای پیش‌فرض فروشگاه
    'shop' => [
        'currency_symbol'  => '$',
        'tax_rate'         => 0.09,
        'shipping_cost'    => 0.00,
        'per_page'         => 9,
        'max_qty_per_item' => 20,
    ],
];
