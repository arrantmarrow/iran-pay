<?php
declare(strict_types=1);

namespace IranPay\Exception;

/** Network failure or unreadable response: the outcome is UNKNOWN, do not assume the payment failed. */
final class TransportException extends IranPayException
{
}
