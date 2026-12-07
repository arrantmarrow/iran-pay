<?php
declare(strict_types=1);

namespace IranPay\Sms;

/** For your own tests: records messages instead of sending. */
final class FakeSms implements SmsProvider
{
    /** @var list<array{mobile:string,message?:string,template?:string,params?:array}> */
    public array $sent = [];

    public function send(string $mobile, string $message): void
    {
        $this->sent[] = ['mobile' => $mobile, 'message' => $message];
    }

    public function sendTemplate(string $mobile, string $template, array $params): void
    {
        $this->sent[] = ['mobile' => $mobile, 'template' => $template, 'params' => $params];
    }
}
