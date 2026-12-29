# انتقال به هاست واقعی

## پیش‌نیاز هاست
PHP 8.1+، MySQL 8 یا MariaDB 10.4+، Apache با `.htaccess` و `mod_rewrite`، گواهی SSL. (فایل `web.config` برای IIS گذاشته شده ولی تست نشده است.)

## مراحل
1. در پنل هاست یک پایگاه داده و کاربر مخصوص با رمز قوی بسازید (از `root` استفاده نکنید).
2. در phpMyAdmin همان پایگاه داده را انتخاب کنید. دو خط `CREATE DATABASE` و `USE` را از ابتدای `database/database.sql` حذف و بعد Import کنید.
3. فایل‌ها را در `public_html` (یا یک زیرپوشه) آپلود کنید.
4. `config/config.sample.php` را به `config/config.local.php` کپی و این‌ها را تنظیم کنید:
   - `app.debug` = `false`
   - `app.url` = آدرس کامل سایت، مثل `https://example.com` (برای لینک بازیابی رمز **الزامی** است)
   - `app.setup_key` = یک رشته‌ی تصادفی طولانی
   - `db.*` = مشخصات پایگاه داده
   - `mail.*` = مشخصات SMTP (پایین)
   - `payment.allow_test` = `false` (پرداخت آزمایشی نباید روی سایت واقعی باشد)
5. پوشه‌های `storage/` و `uploads/` باید برای PHP قابل نوشتن باشند (معمولاً 755 یا 775؛ از 777 استفاده نکنید).
6. **بلافاصله** `https://example.com/admin/setup.php` را باز کنید و با کلید بالا مدیر را بسازید.
7. SSL را فعال و دو خط اجبار HTTPS را در `.htaccess` از حالت توضیح خارج کنید.
8. بررسی کنید که `https://example.com/config/config.local.php` و `/database/database.sql` خطای 403 بدهند.

## تنظیم ایمیل (نیاز به اطلاعات واقعی شما)
```php
'mail' => [
    'transport' => 'smtp',
    'from'      => 'no-reply@example.com',
    'from_name' => 'Shokofeh',
    'smtp' => ['host' => 'mail.example.com', 'port' => 587, 'encryption' => 'tls',
               'username' => 'no-reply@example.com', 'password' => '...'],
],
```
پورت ۵۸۷ با `tls` و پورت ۴۶۵ با `ssl`. بعد از تنظیم، «Forgot password» را با ایمیل خودتان امتحان کنید. ارسال با سرویس واقعی تست نشده است.

## درگاه پرداخت
فعلاً فقط «پرداخت آزمایشی (شبیه‌سازی)» و «پرداخت هنگام تحویل» وجود دارد. برای درگاه واقعی باید کلاسی با رابط `PaymentGateway` در `includes/payment.php` نوشته شود. درگاه‌های واقعی معمولاً کاربر را به سایت بانک می‌برند و برمی‌گردانند، پس یک صفحه‌ی بازگشت و **تأیید سمت سرور** هم لازم است؛ این بخش هنوز ساخته نشده است.

## پشتیبان‌گیری
به‌طور منظم از پایگاه داده (Export در phpMyAdmin)، پوشه‌ی `uploads/` و `config/config.local.php` نسخه بگیرید.

---

# ارتقا از نسخه‌ی قبلی (بدون حذف داده)
1. از پایگاه داده و کل پوشه‌ی سایت پشتیبان بگیرید.
2. مقادیر داخل `config/config.php` قدیمی (اطلاعات پایگاه داده) را یادداشت کنید؛ این فایل عوض می‌شود.
3. فایل‌های جدید را جایگزین کنید و پوشه‌ی `uploads/` قدیمی را نگه دارید.
4. اگر تنظیمات شما با پیش‌فرض فرق داشت، آن‌ها را در `config/config.local.php` بنویسید.
5. در phpMyAdmin پایگاه داده‌ی فعلی را انتخاب و `database/migrations/002_v2.sql` را Import کنید. `database.sql` را **وارد نکنید**. اجرای دوباره‌ی migration بی‌خطر است.
6. مدیر بسازید (`admin/setup.php` یا `tools/create-admin.php`).

نکته: داده‌ی نمونه‌ی نسخه‌ی قدیمی شامل «تعداد فروش» و «امتیاز اولیه»‌ی ساختگی بود. اگر آن داده‌ها در پایگاه شما هست و نمی‌خواهید امتیاز ساختگی نمایش داده شود، پس از پشتیبان‌گیری این دستور را اجرا کنید:
```sql
UPDATE Products SET InitialRating = NULL WHERE InitialRating IS NOT NULL;
```
