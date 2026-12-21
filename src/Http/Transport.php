<?php

declare(strict_types=1);

namespace HarnessRacing\Http;

/**
 * How the SDK talks HTTP. The default is {@see CurlTransport}; give the client your own to route calls through a proxy,
 * a framework HTTP client or a test double.
 */
interface Transport
{
    /**
     * Sends one request and returns the whole answer.
     *
     * @param array<string, string> $headers
     *
     * @throws \HarnessRacing\Exception\ConnectionException when no answer came back
     */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse;

    /**
     * Opens a long-lived request and hands each chunk of the body to $onChunk as it arrives (Server-Sent Events).
     * Returning false from $onChunk closes the connection.
     *
     * @param array<string, string>      $headers
     * @param callable(string): bool      $onChunk
     *
     * @return int the HTTP status
     */
    public function stream(string $method, string $url, array $headers, callable $onChunk, float $timeout): int;
}
