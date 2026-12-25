# iran-pay

پکیج PHP برای درگاه‌های پرداخت و پنل‌های پیامکی ایرانی. به فریم‌ورک خاصی وابسته نیست (Laravel، Symfony، وردپرس یا PHP ساده) و هیچ وابستگی بیرونی ندارد.

| بخش | سرویس‌ها |
|---|---|
| پرداخت | زرین‌پال (v4، با حالت sandbox)، زیبال |
| پیامک | کاوه‌نگار (متن آزاد و `verify/lookup`)، SMS.ir (متن آزاد و قالب)، فراز اس‌ام‌اس (متن آزاد و پترن) |
| تست | `FakeGateway`، `FakeSms` و `FakeHttp` برای تست پروژه‌ی خودتان، بدون شبکه |

**مبلغ‌ها همه به تومان‌اند.** تبدیل به ریال (برای زیبال) خودکار انجام می‌شود.

> **توجه:** درخواست‌ها طبق مستندات رسمی هر سرویس نوشته شده و با پاسخ‌های ساختگی تست شده‌اند. با حساب واقعی هیچ‌کدام امتحان نشده‌اند (درگاه آزمایشی زرین‌پال و زیبال را برای اولین بار خودتان امتحان کنید).

## نصب

```bash
composer require arrantmarrow/iran-pay   # پس از ثبت در Packagist
```

تا آن زمان در `composer.json` پروژه:

```json
{ "repositories": [{ "type": "vcs", "url": "https://github.com/arrantmarrow/iran-pay" }] }
```

## پرداخت

```php
use IranPay\Http\CurlClient;
use IranPay\Payment\ZarinpalGateway;

$gateway = new ZarinpalGateway('MERCHANT-ID', new CurlClient(), sandbox: false);

// ۱) ساخت پرداخت و فرستادن کاربر به درگاه
$start = $gateway->create(50000, 'https://shop.example/callback', 'سفارش ۷');
// $start->transactionId را کنار سفارش ذخیره کنید
header('Location: ' . $start->payUrl);

// ۲) در آدرس بازگشت (callback)
$id = $gateway->callbackTransactionId($_GET);
$order = findOrderByTransactionId($id);              // مبلغ را از دیتابیس خودتان بخوانید
if ($gateway->callbackSucceeded($_GET)) {
    $receipt = $gateway->verify($id, $order->amountToman);
    // $receipt->reference = شماره پیگیری، $receipt->alreadyVerified = پرداخت قبلاً تأیید شده بود
    markPaid($order, $receipt->reference);
}
```

قاعده‌های مهم:
- **مبلغ verify را هرگز از درخواست بازگشت نگیرید**؛ از سفارشی که خودتان ذخیره کرده‌اید.
- بعد از `verify` موفق، سفارش را فقط یک بار تحویل دهید. اگر `alreadyVerified` برابر `true` بود، یعنی قبلاً تأیید شده است.
- `TransportException` یعنی **نتیجه نامعلوم است** (قطع شبکه). پرداخت را ناموفق فرض نکنید؛ بعداً دوباره verify کنید.
- `GatewayException` یعنی درگاه پاسخ داد و درخواست را رد کرد.

زیبال هم همین‌طور است: `new ZibalGateway('MERCHANT', new CurlClient())` (برای تست، merchant برابر `zibal`).

## پیامک

```php
use IranPay\Sms\KavenegarProvider;

$sms = new KavenegarProvider('API-KEY', new CurlClient(), sender: '10004346');
$sms->send('09123456789', 'سلام');

// قالب (کد تأیید): پارامترها به ترتیب به %token، %token2، %token3، %token10، %token20 می‌روند.
// فاصله در سه توکن اول خودکار به نیم‌فاصله تبدیل می‌شود (محدودیت کاوه‌نگار).
$sms->sendTemplate('09123456789', 'otp-template', ['code' => '123456']);
```

SMS.ir: `new SmsIrProvider('API-KEY', new CurlClient(), lineNumber: '3000…')` و برای قالب `sendTemplate($mobile, '100000', ['Code' => '1234'])` (کلیدها نام متغیرهای قالب در پنل‌اند).

فراز اس‌ام‌اس ([مستندات](https://docs.farazsms.com)، [وب‌سایت](https://farazsms.com)):

```php
use IranPay\Sms\FarazSmsProvider;

$sms = new FarazSmsProvider('API-KEY', new CurlClient(), lineNumber: '90008361');
$sms->send('09123456789', 'سلام');

// پترن (کد تأیید): کلیدها نام متغیرهای پترن در پنل‌اند.
$sms->sendTemplate('09123456789', 'pattern-code', ['var1' => '123456']);

// موجودی حساب به تومان
$credit = $sms->balance();
```

همه‌ی خطاها از `IranPay\Exception\IranPayException` ارث می‌برند.

## استفاده در Laravel

```php
// AppServiceProvider::register()
$this->app->singleton(\IranPay\Payment\Gateway::class, fn () =>
    new \IranPay\Payment\ZarinpalGateway(config('services.zarinpal.merchant'), new \IranPay\Http\CurlClient()));
$this->app->singleton(\IranPay\Sms\SmsProvider::class, fn () =>
    new \IranPay\Sms\KavenegarProvider(config('services.kavenegar.key'), new \IranPay\Http\CurlClient()));
// یا: new \IranPay\Sms\FarazSmsProvider(config('services.farazsms.key'), new \IranPay\Http\CurlClient(), config('services.farazsms.line'));
```

بعد `Gateway` و `SmsProvider` را در کنترلر تزریق کنید. در تست‌ها `FakeGateway` و `FakeSms` را به‌جایشان ببندید.

## تست

```bash
php tests/run.php
```

## تست با سرور ساختگی (بدون شبکه‌ی واقعی)

برای تست پایانه‌به‌پایانه (صفحه‌ی بانک، callback، خواندن کد پیامکی) می‌توانید پروژه‌ی [iran-mock-gateways](https://github.com/arrantmarrow/iran-mock-gateways) را اجرا کنید و میزبان درخواست‌ها را به آن برگردانید. کلاینت زیر فقط میزبان را عوض می‌کند؛ بقیه‌ی کد همان است:

```php
use IranPay\Http\{CurlClient, HttpClient};

final class MockHost implements HttpClient
{
    private CurlClient $inner;
    public function __construct(private string $mock = 'http://127.0.0.1:8025') { $this->inner = new CurlClient(); }
    public function request(string $method, string $url, array $data = [], array $headers = [], bool $json = true): array
    {
        return $this->inner->request($method, preg_replace('#^https://[^/]+#', $this->mock, $url), $data, $headers, $json);
    }
}

$gateway = new ZarinpalGateway('11111111-2222-3333-4444-555555555555', new MockHost());
```

زرین‌پال، زیبال و کاوه‌نگار با همین روش روی آن اجرا و آزمایش شده‌اند. آدرس صفحه‌ی بانک (`payUrl`) را هم باید به همان میزبان تغییر دهید. توجه: هر دو پروژه از روی مستندات عمومی نوشته شده‌اند و تطابق‌شان با سرویس واقعی ثابت‌شده نیست.

## اضافه کردن سرویس‌دهنده‌ی جدید

یکی از رابط‌های `Gateway` یا `SmsProvider` را پیاده کنید و برای درخواست‌ها از `HttpClient` استفاده کنید تا با `FakeHttp` قابل تست باشد. درخواست ادغام (Pull Request) خوشحال می‌کند.

## مجوز

MIT
