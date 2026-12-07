<?php
declare(strict_types=1);

namespace IranPay\Http;

use IranPay\Exception\TransportException;

final class CurlClient implements HttpClient
{
    public function __construct(private int $timeout = 20)
    {
    }

    public function request(string $method, string $url, array $data = [], array $headers = [], bool $json = true): array
    {
        $ch = curl_init();
        $h = $headers + ['Accept' => 'application/json'];
        if ($method === 'GET') {
            $url .= ($data ? (str_contains($url, '?') ? '&' : '?') . http_build_query($data) : '');
        } else {
            $h['Content-Type'] = $json ? 'application/json' : 'application/x-www-form-urlencoded';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json ? json_encode($data, JSON_UNESCAPED_UNICODE) : http_build_query($data));
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => array_map(fn ($k, $v) => "$k: $v", array_keys($h), $h),
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new TransportException('Network error: ' . $err);
        }
        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) {
            throw new TransportException('Response is not JSON');
        }
        return $decoded;
    }
}
