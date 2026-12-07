<?php
declare(strict_types=1);

namespace IranPay\Payment;

use IranPay\Exception\GatewayException;
use IranPay\Http\HttpClient;

/** Zibal gateway. Use merchant "zibal" for its test mode. Amounts are converted from Toman to Rial. */
final class ZibalGateway implements Gateway
{
    public function __construct(private string $merchant, private HttpClient $http)
    {
    }

    public function create(int $amountToman, string $callbackUrl, string $description = '', array $extra = []): PaymentStart
    {
        $body = ['merchant' => $this->merchant, 'amount' => $amountToman * 10, 'callbackUrl' => $callbackUrl];
        if ($description !== '') {
            $body['description'] = $description;
        }
        if (!empty($extra['mobile'])) {
            $body['mobile'] = $extra['mobile'];
        }
        $r = $this->http->request('POST', 'https://gateway.zibal.ir/v1/request', $body);
        if (($r['result'] ?? null) !== 100 || empty($r['trackId'])) {
            throw new GatewayException('Zibal request failed: ' . ($r['message'] ?? json_encode($r)), (int) ($r['result'] ?? 0));
        }
        $id = (string) $r['trackId'];
        return new PaymentStart($id, 'https://gateway.zibal.ir/start/' . $id);
    }

    public function verify(string $transactionId, int $amountToman): PaymentReceipt
    {
        $r = $this->http->request('POST', 'https://gateway.zibal.ir/v1/verify', ['merchant' => $this->merchant, 'trackId' => (int) $transactionId]);
        $result = $r['result'] ?? null;
        if ($result !== 100 && $result !== 201) {
            throw new GatewayException('Zibal verify failed: ' . ($r['message'] ?? json_encode($r)), (int) $result);
        }
        // Zibal returns the paid amount: refuse if it differs from what we expected.
        if (isset($r['amount']) && (int) $r['amount'] !== $amountToman * 10) {
            throw new GatewayException('Zibal amount mismatch: paid ' . $r['amount'] . ' rial, expected ' . ($amountToman * 10));
        }
        return new PaymentReceipt($transactionId, (string) ($r['refNumber'] ?? ''), $result === 201, $r['cardNumber'] ?? null);
    }

    public function callbackSucceeded(array $query): bool
    {
        return (string) ($query['success'] ?? '') === '1';
    }

    public function callbackTransactionId(array $query): ?string
    {
        return isset($query['trackId']) ? (string) $query['trackId'] : null;
    }
}
