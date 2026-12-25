<?php
declare(strict_types=1);
spl_autoload_register(function ($c) {
    $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, strlen('IranPay\\'))) . '.php';
    if (is_file($f)) require $f;
});

use IranPay\Exception\{GatewayException, TransportException};
use IranPay\Http\FakeHttp;
use IranPay\Payment\{ZarinpalGateway, ZibalGateway, FakeGateway};
use IranPay\Sms\{KavenegarProvider, SmsIrProvider, FarazSmsProvider, FakeSms};

$fail = 0; $n = 0;
function eq($got, $want, string $label = ''): void {
    global $fail, $n; $n++;
    if ($got !== $want) { $fail++; echo "FAIL $label: got " . var_export($got, true) . " want " . var_export($want, true) . "\n"; }
}
function throws(callable $f, string $class, string $label): void {
    try { $f(); eq('no exception', $class, $label); } catch (Throwable $e) { eq($e instanceof $class, true, $label . ' (' . get_class($e) . ')'); }
}

// ---- Zarinpal
$h = new FakeHttp();
$z = new ZarinpalGateway('MERCHANT', $h);
$h->push(['data' => ['code' => 100, 'authority' => 'A0001'], 'errors' => []]);
$s = $z->create(50000, 'https://shop.test/cb', 'Order 7', ['mobile' => '09123456789']);
eq($s->transactionId, 'A0001'); eq($s->payUrl, 'https://payment.zarinpal.com/pg/StartPay/A0001');
eq($h->requests[0]['url'], 'https://payment.zarinpal.com/pg/v4/payment/request.json');
eq($h->requests[0]['data']['amount'], 50000); eq($h->requests[0]['data']['currency'], 'IRT');
eq($h->requests[0]['data']['metadata'], ['mobile' => '09123456789']);

$h->push(['data' => ['code' => 100, 'ref_id' => 123456, 'card_pan' => '603799******4325'], 'errors' => []]);
$r = $z->verify('A0001', 50000);
eq($r->reference, '123456'); eq($r->alreadyVerified, false); eq($r->cardPan, '603799******4325');
eq($h->requests[1]['data'], ['merchant_id' => 'MERCHANT', 'amount' => 50000, 'authority' => 'A0001']);
$h->push(['data' => ['code' => 101, 'ref_id' => 123456], 'errors' => []]);
eq($z->verify('A0001', 50000)->alreadyVerified, true);
$h->push(['data' => [], 'errors' => ['code' => -51, 'message' => 'failed']]);
throws(fn () => $z->verify('A0001', 50000), GatewayException::class, 'zarinpal verify refused');
$h->push(['data' => [], 'errors' => ['code' => -9, 'message' => 'bad']]);
throws(fn () => $z->create(1, 'x'), GatewayException::class, 'zarinpal create refused');
$h->push(new TransportException('timeout'));
throws(fn () => $z->verify('A0001', 50000), TransportException::class, 'transport error passes through');
eq($z->callbackSucceeded(['Status' => 'OK', 'Authority' => 'A1']), true);
eq($z->callbackSucceeded(['Status' => 'NOK']), false);
eq($z->callbackTransactionId(['Authority' => 'A1']), 'A1');
$hs = new FakeHttp(); $hs->push(['data' => ['code' => 100, 'authority' => 'S1']]);
eq((new ZarinpalGateway('M', $hs, true))->create(1000, 'x')->payUrl, 'https://sandbox.zarinpal.com/pg/StartPay/S1');

// ---- Zibal (toman -> rial)
$h = new FakeHttp(); $b = new ZibalGateway('zibal', $h);
$h->push(['result' => 100, 'trackId' => 98765, 'message' => 'success']);
$s = $b->create(1500, 'https://shop.test/cb');
eq($h->requests[0]['data']['amount'], 15000); eq($s->payUrl, 'https://gateway.zibal.ir/start/98765');
$h->push(['result' => 100, 'amount' => 15000, 'refNumber' => 777, 'cardNumber' => '6037****4325']);
eq($b->verify('98765', 1500)->reference, '777');
eq($h->requests[1]['data']['trackId'], 98765);
$h->push(['result' => 201, 'amount' => 15000, 'refNumber' => 777]);
eq($b->verify('98765', 1500)->alreadyVerified, true);
$h->push(['result' => 100, 'amount' => 10000, 'refNumber' => 777]);
throws(fn () => $b->verify('98765', 1500), GatewayException::class, 'zibal amount mismatch');
$h->push(['result' => 102, 'message' => 'merchant not found']);
throws(fn () => $b->create(1500, 'x'), GatewayException::class, 'zibal create refused');
eq($b->callbackSucceeded(['success' => '1', 'trackId' => '5']), true);
eq($b->callbackSucceeded(['success' => '0']), false);
eq($b->callbackTransactionId(['trackId' => '5']), '5');

// ---- FakeGateway
$g = new FakeGateway(); $s = $g->create(2000, 'x');
eq($g->verify($s->transactionId, 2000)->alreadyVerified, false);
eq($g->verify($s->transactionId, 2000)->alreadyVerified, true);
throws(fn () => $g->verify($s->transactionId, 1), GatewayException::class, 'fake amount mismatch');

// ---- Kavenegar
$h = new FakeHttp(); $k = new KavenegarProvider('KEY', $h, '10004346');
$h->push(['return' => ['status' => 200, 'message' => 'ok']]);
$k->send('09123456789', 'سلام');
eq($h->requests[0]['url'], 'https://api.kavenegar.com/v1/KEY/sms/send.json');
eq($h->requests[0]['data'], ['receptor' => '09123456789', 'message' => 'سلام', 'sender' => '10004346']);
eq($h->requests[0]['json'], false);
$h->push(['return' => ['status' => 200]]);
$k->sendTemplate('09123456789', 'otp', ['code' => '1234', 'name' => 'Ali Reza', 'x' => 'a b', 'l' => 'long text ok', 'r' => 'reason here']);
$d = $h->requests[1]['data'];
eq($h->requests[1]['url'], 'https://api.kavenegar.com/v1/KEY/verify/lookup.json');
eq($d['token'], '1234'); eq($d['token2'], "Ali\u{200c}Reza"); eq($d['token3'], "a\u{200c}b");
eq($d['token10'], 'long text ok'); eq($d['token20'], 'reason here');
$h->push(['return' => ['status' => 418, 'message' => 'credit']]);
throws(fn () => $k->send('0912', 'x'), GatewayException::class, 'kavenegar refused');

// ---- SMS.ir
$h = new FakeHttp(); $s = new SmsIrProvider('APIKEY', $h, '3000');
$h->push(['status' => 1, 'message' => 'ok']);
$s->send('09123456789', 'hi');
eq($h->requests[0]['headers'], ['X-API-KEY' => 'APIKEY']);
eq($h->requests[0]['data'], ['lineNumber' => '3000', 'messageText' => 'hi', 'mobiles' => ['09123456789']]);
$h->push(['status' => 1]);
$s->sendTemplate('09123456789', '100000', ['Code' => '4321']);
eq($h->requests[1]['data'], ['mobile' => '09123456789', 'templateId' => 100000, 'parameters' => [['name' => 'Code', 'value' => '4321']]]);
$h->push(['status' => 0, 'message' => 'bad']);
throws(fn () => $s->send('x', 'y'), GatewayException::class, 'smsir refused');

// ---- Faraz SMS
$h = new FakeHttp(); $f = new FarazSmsProvider('FARAZKEY', $h, '90008361');
$h->push(['status' => 'success', 'message' => '', 'data' => ['id' => 1, 'type' => 'simple', 'status' => 'in-queue']]);
$f->send('09123456789', 'سلام');
eq($h->requests[0]['method'], 'POST');
eq($h->requests[0]['url'], 'https://api.farazsms.com/ws/v1/sms/simple');
eq($h->requests[0]['headers']['Api-Key'], 'FARAZKEY');
eq($h->requests[0]['headers']['Content-Type'], 'application/json');
eq($h->requests[0]['headers']['Accept'], 'application/json');
eq($h->requests[0]['json'], true);
eq($h->requests[0]['data'], ['text' => 'سلام', 'recipients' => ['09123456789'], 'line_number' => '90008361', 'number_format' => 'english']);
$h->push(['status' => 'success', 'message' => '', 'data' => ['id' => 2, 'type' => 'pattern', 'status' => 'in-queue']]);
$f->sendTemplate('09123456789', 'otp-code', ['var1' => '123456', 'var2' => 'Ali']);
eq($h->requests[1]['method'], 'POST');
eq($h->requests[1]['url'], 'https://api.farazsms.com/ws/v1/sms/pattern');
eq($h->requests[1]['headers']['Api-Key'], 'FARAZKEY');
eq($h->requests[1]['json'], true);
eq($h->requests[1]['data'], ['code' => 'otp-code', 'attributes' => ['var1' => '123456', 'var2' => 'Ali'], 'recipient' => '09123456789', 'line_number' => '90008361', 'number_format' => 'english']);
$h->push(['status' => 'success', 'message' => null, 'data' => ['balanceAmount' => 5000, 'balanceCount' => 25, 'details' => []]]);
eq($f->balance(), 5000);
eq($h->requests[2]['method'], 'GET');
eq($h->requests[2]['url'], 'https://api.farazsms.com/ws/v1/account/balance');
eq($h->requests[2]['headers']['Api-Key'], 'FARAZKEY');
$h->push(['status' => 'error', 'data' => null, 'message' => 'Unauthorized']);
throws(fn () => $f->send('0912', 'x'), GatewayException::class, 'farazsms refused');

// ---- FakeSms
$f = new FakeSms(); $f->send('0912', 'a'); $f->sendTemplate('0912', 't', ['c' => 1]);
eq(count($f->sent), 2); eq($f->sent[1]['template'], 't');

echo $fail ? "$fail of $n FAILED\n" : "All $n tests passed\n";
exit($fail ? 1 : 0);
