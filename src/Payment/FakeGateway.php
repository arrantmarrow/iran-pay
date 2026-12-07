<?php
declare(strict_types=1);

namespace IranPay\Payment;

use IranPay\Exception\GatewayException;

/** For your own tests: no network. Pay URL is "{callback}?fake=1&id=..." style via payUrl(). */
final class FakeGateway implements Gateway
{
    /** @var array<string,int> id => amount */
    public array $created = [];
    /** @var array<string,bool> */
    public array $verified = [];
    private int $n = 0;

    public function create(int $amountToman, string $callbackUrl, string $description = '', array $extra = []): PaymentStart
    {
        $id = 'FAKE' . (++$this->n);
        $this->created[$id] = $amountToman;
        return new PaymentStart($id, 'https://fake.test/pay/' . $id);
    }

    public function verify(string $transactionId, int $amountToman): PaymentReceipt
    {
        if (($this->created[$transactionId] ?? null) !== $amountToman) {
            throw new GatewayException('Unknown transaction or amount mismatch');
        }
        $again = $this->verified[$transactionId] ?? false;
        $this->verified[$transactionId] = true;
        return new PaymentReceipt($transactionId, 'REF-' . $transactionId, $again);
    }

    public function callbackSucceeded(array $query): bool
    {
        return ($query['status'] ?? '') === 'ok';
    }

    public function callbackTransactionId(array $query): ?string
    {
        return $query['id'] ?? null;
    }
}
