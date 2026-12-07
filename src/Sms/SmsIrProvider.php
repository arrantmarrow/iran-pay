<?php
declare(strict_types=1);

namespace IranPay\Sms;

use IranPay\Exception\GatewayException;
use IranPay\Http\HttpClient;

final class SmsIrProvider implements SmsProvider
{
    public function __construct(private string $apiKey, private HttpClient $http, private string $lineNumber = '')
    {
    }

    private function post(string $path, array $body): void
    {
        $r = $this->http->request('POST', 'https://api.sms.ir/v1/' . $path, $body, ['X-API-KEY' => $this->apiKey]);
        if (($r['status'] ?? null) !== 1) {
            throw new GatewayException('SMS.ir: ' . ($r['message'] ?? 'unknown error'), (int) ($r['status'] ?? 0));
        }
    }

    public function send(string $mobile, string $message): void
    {
        $this->post('send/bulk', ['lineNumber' => $this->lineNumber, 'messageText' => $message, 'mobiles' => [$mobile]]);
    }

    /** $params: ['Code' => '1234'] — keys are the variable names defined in your SMS.ir template. */
    public function sendTemplate(string $mobile, string $template, array $params): void
    {
        $list = [];
        foreach ($params as $name => $value) {
            $list[] = ['name' => (string) $name, 'value' => (string) $value];
        }
        $this->post('send/verify', ['mobile' => $mobile, 'templateId' => (int) $template, 'parameters' => $list]);
    }
}
