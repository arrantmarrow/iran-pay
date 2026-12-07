<?php
declare(strict_types=1);

namespace IranPay\Payment;

interface Gateway
{
    /** Amount is in TOMAN. Returns the id to store and the URL to send the user to. */
    public function create(int $amountToman, string $callbackUrl, string $description = '', array $extra = []): PaymentStart;

    /**
     * Call from your callback route AFTER checking the user's return status, with the SAME amount you stored
     * (never an amount taken from the callback request).
     */
    public function verify(string $transactionId, int $amountToman): PaymentReceipt;

    /** True if the callback query says the user paid (still call verify()). */
    public function callbackSucceeded(array $query): bool;

    /** Extract the transaction id from the callback query, or null. */
    public function callbackTransactionId(array $query): ?string;
}
