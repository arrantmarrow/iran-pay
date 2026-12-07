<?php
declare(strict_types=1);

namespace IranPay\Payment;

final class PaymentStart
{
    public function __construct(public readonly string $transactionId, public readonly string $payUrl)
    {
    }
}
