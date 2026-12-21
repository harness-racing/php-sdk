<?php

declare(strict_types=1);

namespace HarnessRacing;

use HarnessRacing\Exception\ApiException;
use HarnessRacing\Exception\ConnectionException;
use HarnessRacing\Exception\HarnessRacingException;
use HarnessRacing\Exception\QuotaExceededException;
use HarnessRacing\Exception\RateLimitException;
use HarnessRacing\Exception\ServerException;
use HarnessRacing\Http\CurlTransport;
use HarnessRacing\Http\HttpResponse;
use HarnessRacing\Http\Transport;
use HarnessRacing\Resource\Account;
use HarnessRacing\Resource\Archive;
use HarnessRacing\Resource\Changes;
use HarnessRacing\Resource\Days;
use HarnessRacing\Resource\Games;
use HarnessRacing\Resource\Horses;
use HarnessRacing\Resource\Meetings;
use HarnessRacing\Resource\Odds;
use HarnessRacing\Resource\People;
use HarnessRacing\Resource\Racecards;
use HarnessRacing\Resource\Ratings;
use HarnessRacing\Resource\Reference;
use HarnessRacing\Resource\Results;
use HarnessRacing\Resource\Stats;
use HarnessRacing\Resource\Stream;
use HarnessRacing\Resource\Webhooks;

/**
 * The Harness Racing API client.
 *
 *     $hr = new HarnessRacing\Client('your-key');            // or set HARNESS_RACING_API_KEY
 *     foreach ($hr->results->yesterday(country: 'SE') as $race) { ... }
 *
 * Every endpoint hangs off one of the resources below; {@see get()} reaches any path directly.
 */
final class Client
{
    public const VERSION = '1.0.0';
    public const BASE_URL = 'https://api.harnessracingapi.com';

    public readonly Reference $reference;
    public readonly Account $account;
    public readonly Meetings $meetings;
    public readonly Racecards $racecards;
    public readonly Days $days;
    public readonly Changes $changes;
    public readonly Results $results;
    public readonly Odds $odds;
    public readonly Games $games;
    public readonly Archive $archive;
    public readonly Horses $horses;
    public readonly People $drivers;
    public readonly People $trainers;
    public readonly Ratings $ratings;
    public readonly Stats $stats;
    public readonly Webhooks $webhooks;
    public readonly Stream $stream;

    private readonly string $apiKey;
    private readonly string $baseUrl;
    private readonly float $timeout;
    private readonly int $maxRetries;
    private readonly float $retryBaseDelay;
    private readonly float $maxRetryDelay;
    private readonly string $userAgent;
    private readonly Transport $transport;
    /** @var \Closure(float): void */
    private readonly \Closure $sleep;
    private ?RateLimit $lastRateLimit = null;

    /**
     * @param string|null $apiKey  your key; when null, the HARNESS_RACING_API_KEY environment variable
     * @param array{
     *     base_url?: string,
     *     timeout?: float,
     *     max_retries?: int,
     *     retry_base_delay?: float,
     *     max_retry_delay?: float,
     *     user_agent?: string,
     *     transport?: Transport,
     *     sleep?: callable(float): void,
     * } $options
     */
    public function __construct(?string $apiKey = null, array $options = [])
    {
        $key = $apiKey ?? (getenv('HARNESS_RACING_API_KEY') ?: null);
        if ($key === null || trim($key) === '') {
            throw new HarnessRacingException('No API key: pass it to new Client($key), or set HARNESS_RACING_API_KEY. A free key takes a minute at https://harnessracingapi.com/account');
        }
        $this->apiKey = trim($key);
        $this->baseUrl = rtrim($options['base_url'] ?? self::BASE_URL, '/');
        $this->timeout = (float) ($options['timeout'] ?? 30.0);
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? 2));
        $this->retryBaseDelay = (float) ($options['retry_base_delay'] ?? 0.5);
        $this->maxRetryDelay = (float) ($options['max_retry_delay'] ?? 30.0);
        $this->userAgent = trim(($options['user_agent'] ?? '') . ' harness-racing-php-sdk/' . self::VERSION . ' php/' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION);
        $this->transport = $options['transport'] ?? new CurlTransport();
        $sleep = $options['sleep'] ?? static function (float $s): void { usleep((int) round($s * 1e6)); };
        $this->sleep = \Closure::fromCallable($sleep);

        $this->reference = new Reference($this);
        $this->account = new Account($this);
        $this->meetings = new Meetings($this);
        $this->racecards = new Racecards($this);
        $this->days = new Days($this);
        $this->changes = new Changes($this);
        $this->results = new Results($this);
        $this->odds = new Odds($this);
        $this->games = new Games($this);
        $this->archive = new Archive($this);
        $this->horses = new Horses($this);
        $this->drivers = new People($this, 'drivers');
        $this->trainers = new People($this, 'trainers');
        $this->ratings = new Ratings($this);
        $this->stats = new Stats($this);
        $this->webhooks = new Webhooks($this);
        $this->stream = new Stream($this);
    }

    /** The limits the last answer reported, or null before the first call. */
    public function lastRateLimit(): ?RateLimit
    {
        return $this->lastRateLimit;
    }

    /**
     * Any GET path, with its query. Path parameters in braces are filled from $params:
     * `$hr->get('/v1/races/{id}', ['id' => 'hr_rc_1px'])`.
     *
     * @param array<string, mixed> $params
     */
    public function get(string $path, array $params = []): Response
    {
        return $this->request('GET', $path, $params);
    }

    /**
     * One call: builds the address, sends the key, retries what is safe to retry, and turns an error answer into an exception.
     *
     * @param array<string, mixed>      $params path and query parameters; null values are left out
     * @param array<string, mixed>|null $json   a JSON body (POST)
     *
     * @throws ApiException|ConnectionException
     */
    public function request(string $method, string $path, array $params = [], ?array $json = null): Response
    {
        [$url, $query] = $this->buildUrl($path, $params);
        $http = $this->send($method, $url, $json === null ? null : (string) json_encode(self::clean($json), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $body = json_decode($http->body, true);
        if (!is_array($body) || !array_key_exists('data', $body)) {
            throw new ApiException('The API sent an answer the SDK could not read (HTTP ' . $http->status . ').', $http->status, 'bad_response', [], $http->header('x-request-id'), $http);
        }
        $next = null;
        if ($method === 'GET') {
            $next = function (string $cursor) use ($path, $params): Response {
                unset($params['page']);
                return $this->request('GET', $path, ['cursor' => $cursor] + $params);
            };
        }
        return new Response($body['data'], is_array($body['meta'] ?? null) ? $body['meta'] : [], $http, $next);
    }

    /**
     * A GET whose answer is a file, not JSON (the archive day files): the body as it came.
     *
     * @param array<string, mixed> $params
     */
    public function download(string $path, array $params = []): HttpResponse
    {
        [$url] = $this->buildUrl($path, $params);
        return $this->send('GET', $url, null, 'text/csv, application/x-ndjson, application/gzip, */*');
    }

    /**
     * @internal used by {@see Stream}
     *
     * @param array<string, mixed>   $params
     * @param array<string, string>  $extraHeaders
     * @param callable(string): bool $onChunk
     */
    public function openStream(string $path, array $params, array $extraHeaders, callable $onChunk, float $timeout): int
    {
        [$url] = $this->buildUrl($path, $params);
        return $this->transport->stream('GET', $url, $this->headers('text/event-stream') + $extraHeaders, $onChunk, $timeout);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{0: string, 1: array<string, string>}
     */
    public function buildUrl(string $path, array $params): array
    {
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }
        $path = (string) preg_replace_callback('~\{(\w+)\}~', static function (array $m) use (&$params): string {
            $v = $params[$m[1]] ?? null;
            if ($v === null || $v === '') {
                throw new \InvalidArgumentException("{$m[1]} is required for this call.");
            }
            unset($params[$m[1]]);
            return rawurlencode(self::scalar($m[1], $v));
        }, $path);
        $query = [];
        foreach (self::clean($params) as $k => $v) {
            $query[$k] = self::scalar((string) $k, $v);
        }
        $qs = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        return [$this->baseUrl . $path . ($qs !== '' ? '?' . $qs : ''), $query];
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $accept = 'application/json'): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => $accept,
            'User-Agent' => $this->userAgent,
        ];
    }

    private function send(string $method, string $url, ?string $body, string $accept = 'application/json'): HttpResponse
    {
        $headers = $this->headers($accept) + ($body !== null ? ['Content-Type' => 'application/json'] : []);
        $idempotent = in_array($method, ['GET', 'HEAD', 'DELETE'], true);
        $attempt = 0;
        while (true) {
            try {
                $r = $this->transport->send($method, $url, $headers, $body, $this->timeout);
            } catch (ConnectionException $e) {
                if (!$idempotent || $attempt >= $this->maxRetries) {
                    throw $e;
                }
                ($this->sleep)($this->backoff($attempt++, null));
                continue;
            }
            $this->lastRateLimit = RateLimit::fromHeaders(static fn(string $h) => $r->header($h));
            if ($r->status < 400) {
                return $r;
            }
            $e = ApiException::fromResponse($r);
            // retried: a minute's rate limit (any method: the call was refused before it ran) and, for calls safe to repeat,
            // server errors. Never retried: a day's quota, a bad request, a missing key or plan
            $retry = ($e instanceof RateLimitException && !$e instanceof QuotaExceededException)
                || ($idempotent && $e instanceof ServerException && $e->errorCode !== 'not_ready');
            if (!$retry || $attempt >= $this->maxRetries) {
                throw $e;
            }
            $wait = $r->header('retry-after');
            ($this->sleep)($this->backoff($attempt++, $wait !== null && is_numeric($wait) ? (float) $wait : null));
        }
    }

    private function backoff(int $attempt, ?float $retryAfter): float
    {
        $s = $retryAfter ?? ($this->retryBaseDelay * (2 ** $attempt) * (1 + mt_rand(0, 250) / 1000));
        return min($this->maxRetryDelay, max(0.0, $s));
    }

    /**
     * Drops nulls, so an argument left out is never sent.
     *
     * @param array<array-key, mixed> $a
     *
     * @return array<array-key, mixed>
     */
    private static function clean(array $a): array
    {
        return array_filter($a, static fn($v) => $v !== null && $v !== [] && $v !== '');
    }

    /**
     * One query value as the API reads it: lists comma separated, booleans as true or false, dates as YYYY-MM-DD and
     * times (since) as ISO 8601 in UTC.
     */
    private static function scalar(string $name, mixed $v): string
    {
        if ($v instanceof \DateTimeInterface) {
            $utc = \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone('UTC'));
            return $name === 'since' ? $utc->format('Y-m-d\TH:i:s\Z') : \DateTimeImmutable::createFromInterface($v)->format('Y-m-d');
        }
        if ($v instanceof \BackedEnum) {
            return (string) $v->value;
        }
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        if (is_array($v)) {
            return implode(',', array_map(static fn($x) => self::scalar($name, $x), $v));
        }
        return (string) $v;
    }
}
