<?php
declare(strict_types=1);

namespace IranPay\Http;

/** Scripted HTTP client for tests: queue responses, inspect $requests afterwards. */
final class FakeHttp implements HttpClient
{
    /** @var list<array{method:string,url:string,data:array,headers:array,json:bool}> */
    public array $requests = [];
    /** @var list<array|\Throwable> */
    private array $queue = [];

    public function push(array|\Throwable $response): self
    {
        $this->queue[] = $response;
        return $this;
    }

    public function request(string $method, string $url, array $data = [], array $headers = [], bool $json = true): array
    {
        $this->requests[] = compact('method', 'url', 'data', 'headers', 'json');
        $next = array_shift($this->queue) ?? throw new \LogicException('FakeHttp: no response queued');
        if ($next instanceof \Throwable) {
            throw $next;
        }
        return $next;
    }
}
