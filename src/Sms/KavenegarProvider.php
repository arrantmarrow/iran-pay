<?php
declare(strict_types=1);

namespace IranPay\Sms;

use IranPay\Exception\GatewayException;
use IranPay\Http\HttpClient;

final class KavenegarProvider implements SmsProvider
{
    public function __construct(private string $apiKey, private HttpClient $http, private string $sender = '')
    {
    }

    private function call(string $path, array $data): void
    {
        $r = $this->http->request('POST', "https://api.kavenegar.com/v1/{$this->apiKey}/$path.json", $data, [], false);
        $status = $r['return']['status'] ?? null;
        if ($status !== 200) {
            throw new GatewayException('Kavenegar: ' . ($r['return']['message'] ?? 'unknown error'), (int) $status);
        }
    }

    public function send(string $mobile, string $message): void
    {
        $this->call('sms/send', array_filter(['receptor' => $mobile, 'message' => $message, 'sender' => $this->sender]));
    }

    /** Params map to %token, %token2, %token3 (no spaces allowed), then %token10 / %token20 for the 4th and 5th. */
    public function sendTemplate(string $mobile, string $template, array $params): void
    {
        $keys = ['token', 'token2', 'token3', 'token10', 'token20'];
        $data = ['receptor' => $mobile, 'template' => $template];
        foreach (array_values($params) as $i => $v) {
            if (!isset($keys[$i])) {
                break;
            }
            $v = (string) $v;
            $data[$keys[$i]] = in_array($keys[$i], ['token', 'token2', 'token3'], true) ? str_replace(' ', "\u{200c}", $v) : $v;
        }
        $this->call('verify/lookup', $data);
    }
}
