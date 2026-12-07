<?php
declare(strict_types=1);

namespace IranPay\Sms;

interface SmsProvider
{
    /** Free-text SMS. Mobile like 09123456789. */
    public function send(string $mobile, string $message): void;

    /** Template (OTP / verify) SMS. $params are named values, in the order the template expects them. */
    public function sendTemplate(string $mobile, string $template, array $params): void;
}
