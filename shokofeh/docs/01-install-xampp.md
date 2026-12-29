# نصب و اجرا روی XAMPP

## پیش‌نیاز
- XAMPP با PHP 8.1 یا بالاتر (تست واقعی فقط با PHP 8.3 انجام شده است).
- افزونه‌های PHP: `pdo_mysql`، `mbstring`، `fileinfo` و `gd`. در XAMPP اگر `gd` غیرفعال است، در `php.ini` علامت `;` را از ابتدای `extension=gd` بردارید و Apache را دوباره اجرا کنید. بدون gd تصویرها بررسی می‌شوند ولی کوچک و بازسازی نمی‌شوند.
- ماژول `mod_rewrite` آپاچی (در XAMPP به‌طور پیش‌فرض فعال است).

## مراحل
1. پوشه‌ی `shokofeh` را در `C:\xampp\htdocs\` کپی کنید.
2. در XAMPP Control Panel دکمه‌ی Start را برای **Apache** و **MySQL** بزنید.
3. `http://localhost/phpmyadmin` را باز کنید و از سربرگ **Import** فایل `database/database.sql` را وارد کنید. پایگاه داده‌ی `shokofeh` و جدول‌ها ساخته می‌شوند. این فایل فقط برای **نصب تازه** است.
4. (اختیاری، فقط برای نمایش و آزمایش) فایل `database/demo-data.sql` را هم Import کنید.
5. سایت: `http://localhost/shokofeh/`

تنظیمات پیش‌فرض با XAMPP (کاربر `root` بدون رمز) کار می‌کند. اگر تنظیمات شما فرق دارد، `config/config.sample.php` را با نام `config/config.local.php` کپی و آن را ویرایش کنید.

## ساخت مدیر کل
- اگر داده‌ی نمایشی را وارد نکرده‌اید، `http://localhost/shokofeh/admin/setup.php` را باز کنید. این صفحه فقط تا وقتی هیچ مدیری وجود ندارد کار می‌کند.
- یا از خط فرمان: `C:\xampp\php\php.exe tools\create-admin.php you@example.com Ali Ahmadi`

## حساب‌های آزمایشی (فقط با demo-data.sql)
| نقش | ایمیل | رمز |
|---|---|---|
| مدیر | admin@shokofeh.test | Admin@12345 |
| فروشنده | seller@shokofeh.test | Seller@12345 |
| فروشنده‌ی دوم | seller2@shokofeh.test | Seller2@12345 |
| خریدار | customer@shokofeh.test | Customer@12345 |

**این رمزها عمومی‌اند. روی سایت واقعی demo-data.sql را وارد نکنید.**

## کدهای تخفیف نمونه
`WELCOME10` (ده درصد) و `SAVE5` (۵ واحد، حداقل خرید ۳۰) فقط در داده‌ی نمایشی وجود دارند.

## بازیابی رمز روی سیستم خودتان
تا ایمیل تنظیم نشده، نامه‌ها در `storage/logs/mail.log` ذخیره می‌شوند. اگر در `config.local.php` مقدار `app.debug` را `true` بگذارید، لینک بازیابی روی همان کامپیوتر در صفحه هم نشان داده می‌شود.

## اگر خطا دیدید
- صفحه‌ی «Something went wrong»: فایل `storage/logs/error.log` را بخوانید. معمولاً MySQL خاموش است یا مشخصات اتصال اشتباه است.
- آدرس‌ها ۴۰۴ می‌دهند: مطمئن شوید `.htaccess` کپی شده و `AllowOverride All` فعال است.
