<?php
declare(strict_types=1);

namespace IranPay\Sms;

use IranPay\Exception\GatewayException;
use IranPay\Http\HttpClient;

/** Faraz SMS REST API (https://docs.farazsms.com). */
final class FarazSmsProvider implements SmsProvider
{
    private const BASE = 'https://api.farazsms.com/ws/v1/';

    public function __construct(private string $apiKey, private HttpClient $http, private string $lineNumber = '')
    {
    }

    /** @return array<string,string> */
    private function headers(): array
    {
        return [
            'Api-Key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, array $body = []): array
    {
        $r = $this->http->request($method, self::BASE . $path, $body, $this->headers());
        if (($r['status'] ?? null) !== 'success') {
            $message = $r['message'] ?? null;
            throw new GatewayException('Faraz SMS: ' . (is_string($message) && $message !== '' ? $message : 'unknown error'));
        }
        return $r;
    }

    public function send(string $mobile, string $message): void
    {
        $this->request('POST', 'sms/simple', [
            'text' => $message,
            'recipients' => [$mobile],
            'line_number' => $this->lineNumber,
            'number_format' => 'english',
        ]);
    }

    /** $params: ['var1' => 'val1'] — keys are the variable names defined in your Faraz SMS pattern. */
    public function sendTemplate(string $mobile, string $template, array $params): void
    {
        $attributes = [];
        foreach ($params as $name => $value) {
            $attributes[(string) $name] = (string) $value;
        }
        $this->request('POST', 'sms/pattern', [
            'code' => $template,
            'attributes' => $attributes,
            'recipient' => $mobile,
            'line_number' => $this->lineNumber,
            'number_format' => 'english',
        ]);
    }

    /** Account credit in Toman (`balanceAmount` from GET /ws/v1/account/balance). */
    public function balance(): int
    {
        $r = $this->request('GET', 'account/balance');
        return (int) ($r['data']['balanceAmount'] ?? 0);
    }
}
