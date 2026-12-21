<?php

declare(strict_types=1);

namespace HarnessRacing\Tests;

use HarnessRacing\Http\HttpResponse;
use HarnessRacing\Http\Transport;

/**
 * A transport that answers from a queue and records every request, so tests run with no network.
 */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    /** @var list<HttpResponse|\Throwable> */
    private array $queue = [];

    /** @var list<string> */
    public array $streamChunks = [];

    /** @param array<string, mixed> $body */
    public function json(int $status, array $body, array $headers = []): self
    {
        $this->queue[] = new HttpResponse($status, array_change_key_case($headers + ['x-request-id' => 'req_test'], CASE_LOWER), (string) json_encode($body));
        return $this;
    }

    public function raw(int $status, string $body, array $headers = []): self
    {
        $this->queue[] = new HttpResponse($status, array_change_key_case($headers, CASE_LOWER), $body);
        return $this;
    }

    public function fail(\Throwable $e): self
    {
        $this->queue[] = $e;
        return $this;
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body');
        $next = array_shift($this->queue);
        if ($next === null) {
            throw new \LogicException("No answer queued for $method $url");
        }
        if ($next instanceof \Throwable) {
            throw $next;
        }
        return $next;
    }

    public function stream(string $method, string $url, array $headers, callable $onChunk, float $timeout): int
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => null];
        $chunks = $this->streamChunks;
        $this->streamChunks = [];
        foreach ($chunks as $c) {
            if ($onChunk($c) === false) {
                break;
            }
        }
        return 200;
    }

    /** The query of the nth request, decoded. */
    public function query(int $n = 0): array
    {
        parse_str((string) parse_url($this->requests[$n]['url'], PHP_URL_QUERY), $q);
        return $q;
    }

    public function path(int $n = 0): string
    {
        return (string) parse_url($this->requests[$n]['url'], PHP_URL_PATH);
    }
}
