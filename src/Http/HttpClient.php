<?php
declare(strict_types=1);

namespace IranPay\Http;

interface HttpClient
{
    /**
     * @param array<string,string> $headers
     * @return array<string,mixed> decoded JSON response
     * @throws \IranPay\Exception\TransportException on network failure or non-JSON body
     */
    public function request(string $method, string $url, array $data = [], array $headers = [], bool $json = true): array;
}
