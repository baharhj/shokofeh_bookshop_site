<?php
declare(strict_types=1);

/*
 * درگاه‌های پرداخت.
 * 
 * در این پروژه هیچ درگاه واقعی وجود ندارد: اتصال آن به قرارداد پذیرندگی و
 * مستندات API ارائه‌دهنده نیاز دارد. برای افزودن:
 *   ۱. رابط PaymentGateway را پیاده کنید (charge() وضعیت 'pending' و آدرس هدایت برگرداند
 *      و یک صفحه‌ی بازگشت نتیجه را در سرور از ارائه‌دهنده تایید کند)،
 *   ۲. آن را در payment_gateways() ثبت کنید،
 *   ۳. نام روشش را به محدودیت CK_Payments_Method اضافه کنید.
 * هرگز با داده‌ی فرستاده‌شده از مرورگر سفارش را پرداخت‌شده نکنید و هرگز شماره‌ی کارت ذخیره نکنید.
 */
// قراردادی که هر روش پرداخت باید رعایت کند
interface PaymentGateway
{
    public function label(): string;
    public function description(): string;
    /** خروجی @return array{status:string,reference:?string} وضعیت: 'paid' یا 'pending' */
    public function charge(float $amount): array;
}

// پرداخت آزمایشی (پول واقعی جابه‌جا نمی‌شود)
final class TestGateway implements PaymentGateway
{
    public function label(): string { return 'Test payment (simulated)'; }
    public function description(): string { return 'No real money is charged and no card details are collected. The order is marked as paid for demonstration.'; }
    public function charge(float $amount): array { return ['status' => 'paid', 'reference' => 'TEST-' . strtoupper(bin2hex(random_bytes(5)))]; }
}

// پرداخت هنگام تحویل
final class CashOnDelivery implements PaymentGateway
{
    public function label(): string { return 'Pay on delivery'; }
    public function description(): string { return 'Pay in cash when the books arrive.'; }
    public function charge(float $amount): array { return ['status' => 'pending', 'reference' => null]; }
}

/** خروجی @return array<string,PaymentGateway> روش‌های فعال */
// روش‌های پرداخت فعال در تنظیمات
function payment_gateways(): array
{
    $g = [];
    if (cfg('payment.allow_test')) $g['test'] = new TestGateway();
    if (cfg('payment.allow_cod'))  $g['cod']  = new CashOnDelivery();
    return $g;
}
