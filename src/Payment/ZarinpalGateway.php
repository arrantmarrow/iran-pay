<?php
declare(strict_types=1);

namespace IranPay\Payment;

use IranPay\Exception\GatewayException;
use IranPay\Http\HttpClient;

/** Zarinpal API v4. Set $sandbox for sandbox.zarinpal.com. */
final class ZarinpalGateway implements Gateway
{
    public function __construct(private string $merchantId, private HttpClient $http, private bool $sandbox = false)
    {
    }

    private function host(): string
    {
        return $this->sandbox ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    public function create(int $amountToman, string $callbackUrl, string $description = '', array $extra = []): PaymentStart
    {
        $body = [
            'merchant_id' => $this->merchantId, 'amount' => $amountToman, 'currency' => 'IRT',
            'callback_url' => $callbackUrl, 'description' => $description ?: 'Payment',
        ];
        if (!empty($extra['mobile']) || !empty($extra['email'])) {
            $body['metadata'] = array_filter(['mobile' => $extra['mobile'] ?? null, 'email' => $extra['email'] ?? null]);
        }
        $r = $this->http->request('POST', $this->host() . '/pg/v4/payment/request.json', $body);
        $code = $r['data']['code'] ?? null;
        if ($code !== 100 || empty($r['data']['authority'])) {
            throw new GatewayException('Zarinpal request failed: ' . json_encode($r['errors'] ?? $r, JSON_UNESCAPED_UNICODE), (int) ($r['errors']['code'] ?? 0));
        }
        $a = $r['data']['authority'];
        return new PaymentStart($a, $this->host() . '/pg/StartPay/' . $a);
    }

    public function verify(string $transactionId, int $amountToman): PaymentReceipt
    {
        $r = $this->http->request('POST', $this->host() . '/pg/v4/payment/verify.json', [
            'merchant_id' => $this->merchantId, 'amount' => $amountToman, 'authority' => $transactionId,
        ]);
        $code = $r['data']['code'] ?? null;
        if ($code !== 100 && $code !== 101) {
            throw new GatewayException('Zarinpal verify failed: ' . json_encode($r['errors'] ?? $r, JSON_UNESCAPED_UNICODE), (int) ($r['errors']['code'] ?? 0));
        }
        return new PaymentReceipt($transactionId, (string) ($r['data']['ref_id'] ?? ''), $code === 101, $r['data']['card_pan'] ?? null);
    }

    public function callbackSucceeded(array $query): bool
    {
        return ($query['Status'] ?? '') === 'OK';
    }

    public function callbackTransactionId(array $query): ?string
    {
        return isset($query['Authority']) ? (string) $query['Authority'] : null;
    }
}
