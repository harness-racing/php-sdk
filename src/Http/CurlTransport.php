<?php

declare(strict_types=1);

namespace HarnessRacing\Http;

use HarnessRacing\Exception\ConnectionException;

/**
 * The default transport, on ext-curl: HTTP/2 where the server offers it, gzip, and one handle kept between calls so
 * the connection is reused.
 */
final class CurlTransport implements Transport
{
    /** @var \CurlHandle|null */
    private $handle = null;

    /**
     * @param array<int, mixed> $curlOptions extra CURLOPT_* settings (a proxy, a CA bundle)
     */
    public function __construct(private readonly array $curlOptions = [])
    {
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse
    {
        $ch = $this->handle ??= curl_init();
        curl_reset($ch);
        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => self::headerLines($headers),
            CURLOPT_TIMEOUT_MS => (int) round($timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) round(min($timeout, 10.0) * 1000),
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2TLS,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$respHeaders): int {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $respHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
        ] + ($body !== null ? [CURLOPT_POSTFIELDS => $body] : []) + $this->curlOptions);

        $out = curl_exec($ch);
        if ($out === false) {
            throw new ConnectionException('Could not reach the Harness Racing API: ' . curl_error($ch), curl_errno($ch));
        }
        return new HttpResponse((int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $respHeaders, (string) $out);
    }

    public function stream(string $method, string $url, array $headers, callable $onChunk, float $timeout): int
    {
        $ch = curl_init();
        $stopped = false;
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => self::headerLines($headers),
            CURLOPT_TIMEOUT_MS => (int) round($timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => 10000,
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use ($onChunk, &$stopped): int {
                if ($onChunk($chunk) === false) {
                    $stopped = true;
                    return 0;                                      // tells curl to close the connection
                }
                return strlen($chunk);
            },
        ] + $this->curlOptions);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);
        // a stream ends by our own stop, by the server or by the timeout: only a connection that never opened is an error
        if ($ok === false && !$stopped && $status === 0 && $errno !== CURLE_OPERATION_TIMEDOUT) {
            throw new ConnectionException('Could not reach the Harness Racing API stream: ' . $error, $errno);
        }
        return $status;
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private static function headerLines(array $headers): array
    {
        $lines = [];
        foreach ($headers as $k => $v) {
            $lines[] = $k . ': ' . $v;
        }
        return $lines;
    }
}
