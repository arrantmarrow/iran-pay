<?php
declare(strict_types=1);

namespace IranPay\Payment;

final class PaymentReceipt
{
    public function __construct(
        public readonly string $transactionId,
        public readonly string $reference,
        /** True when the provider says this payment had already been verified before (idempotent success). */
        public readonly bool $alreadyVerified = false,
        public readonly ?string $cardPan = null,
    ) {
    }
}
