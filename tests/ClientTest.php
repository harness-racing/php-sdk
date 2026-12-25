<?php

declare(strict_types=1);

namespace HarnessRacing\Tests;

use HarnessRacing\Client;
use HarnessRacing\Exception\AuthenticationException;
use HarnessRacing\Exception\ConnectionException;
use HarnessRacing\Exception\HarnessRacingException;
use HarnessRacing\Exception\NotFoundException;
use HarnessRacing\Exception\QuotaExceededException;
use HarnessRacing\Exception\RateLimitException;
use HarnessRacing\Exception\ServerException;
use HarnessRacing\Exception\UpgradeRequiredException;
use HarnessRacing\Exception\ValidationException;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private FakeTransport $t;
    /** @var list<float> */
    private array $slept = [];

    private function client(array $opts = []): Client
    {
        $this->t = new FakeTransport();
        $this->slept = [];
        return new Client('test_key', $opts + ['transport' => $this->t, 'sleep' => function (float $s): void { $this->slept[] = $s; }]);
    }

    public function testSendsTheKeyAndAUserAgent(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->reference->countries();
        $h = $this->t->requests[0]['headers'];
        self::assertSame('test_key', $h['X-API-Key']);
        self::assertStringContainsString('harness-racing-php-sdk/', $h['User-Agent']);
        self::assertSame('https://api.harnessracingapi.com/v1/countries', $this->t->requests[0]['url']);
    }

    public function testMissingKeyIsRefusedEarly(): void
    {
        putenv('HARNESS_RACING_API_KEY');
        $this->expectException(HarnessRacingException::class);
        new Client(null, ['transport' => new FakeTransport()]);
    }

    public function testParametersAreNormalised(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->results->list(date: new \DateTimeImmutable('2026-12-20 23:30', new \DateTimeZone('Europe/Stockholm')), country: ['SE', 'NO']);
        self::assertSame('/v1/results', $this->t->path());
        self::assertSame(['date' => '2026-12-20', 'country' => 'SE,NO'], $this->t->query());
    }

    public function testSinceIsSentAsUtc(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->changes->since(new \DateTimeImmutable('2026-12-21 19:00', new \DateTimeZone('Europe/Paris')), kind: 'scratching');
        self::assertSame(['since' => '2026-12-21T18:00:00Z', 'kind' => 'scratching'], $this->t->query());
    }

    public function testNullsAreNeverSent(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->racecards->list();
        self::assertSame([], $this->t->query());
    }

    public function testPathParametersAreEncoded(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => ['id' => 'a/b'], 'meta' => []]);
        $hr->horses->get('a/b c');
        self::assertSame('/v1/horses/a%2Fb%20c', $this->t->path());
    }

    public function testResponseActsLikeItsData(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => ['id' => 'hr_rc_1', 'runners' => [1, 2]], 'meta' => ['x' => 1]], ['X-Cache' => 'hit', 'X-RateLimit-Remaining' => '59', 'X-Quota-Remaining' => '9990']);
        $r = $hr->racecards->race('hr_rc_1');
        self::assertSame('hr_rc_1', $r['id']);
        self::assertSame('hit', $r->cache());
        self::assertSame('req_test', $r->requestId());
        self::assertSame(59, $r->rateLimit()->remaining);
        self::assertSame(9990, $hr->lastRateLimit()?->quotaRemaining);
    }

    public function testPaginationFollowsTheCursor(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [['id' => 1], ['id' => 2]], 'meta' => ['next_cursor' => 'c2']]);
        $this->t->json(200, ['data' => [['id' => 3]], 'meta' => ['next_cursor' => null]]);
        $ids = [];
        foreach ($hr->results->yesterday(country: 'SE')->items() as $race) {
            $ids[] = $race['id'];
        }
        self::assertSame([1, 2, 3], $ids);
        self::assertSame(['cursor' => 'c2', 'country' => 'SE'], $this->t->query(1));
    }

    public function testItemsStopsAtMax(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [1, 2, 3], 'meta' => ['next_cursor' => 'c2']]);
        self::assertSame([1, 2], iterator_to_array($hr->horses->list()->items(2)));
        self::assertCount(1, $this->t->requests);
    }

    /** @return iterable<string, array{int, array<string, mixed>, class-string}> */
    public static function errors(): iterable
    {
        yield 'unauthorized' => [401, ['code' => 'unauthorized', 'message' => 'Send your key'], AuthenticationException::class];
        yield 'upgrade' => [403, ['code' => 'upgrade_required', 'message' => 'Analyst only', 'plan_needed' => 'analyst'], UpgradeRequiredException::class];
        yield 'not found' => [404, ['code' => 'not_found', 'message' => 'No race'], NotFoundException::class];
        yield 'unknown parameter' => [422, ['code' => 'unknown_parameter', 'message' => 'x is not a parameter', 'allowed' => ['date']], ValidationException::class];
        yield 'quota' => [429, ['code' => 'quota_exceeded', 'message' => 'Spent'], QuotaExceededException::class];
    }

    /** @dataProvider errors */
    #[\PHPUnit\Framework\Attributes\DataProvider('errors')]
    public function testErrorsMapToExceptions(int $status, array $err, string $class): void
    {
        $hr = $this->client();
        $this->t->json($status, ['error' => $err + ['docs' => 'https://harnessracingapi.com/documentation/errors']]);
        try {
            $hr->results->get('hr_rc_1');
            self::fail('no exception');
        } catch (\Throwable $e) {
            self::assertInstanceOf($class, $e);
            self::assertSame($err['code'], $e->errorCode);
            self::assertStringContainsString('req_test', $e->getMessage());
            if ($e instanceof UpgradeRequiredException) {
                self::assertSame('analyst', $e->planNeeded());
            }
            if ($e instanceof ValidationException) {
                self::assertSame(['date'], $e->allowed());
            }
        }
        self::assertCount(1, $this->t->requests, 'never retried');
    }

    public function testRateLimitIsRetriedAfterRetryAfter(): void
    {
        $hr = $this->client();
        $this->t->json(429, ['error' => ['code' => 'rate_limited', 'message' => 'Slow down']], ['Retry-After' => '3']);
        $this->t->json(200, ['data' => ['ok' => true], 'meta' => []]);
        self::assertTrue($hr->reference->status()['ok']);
        self::assertSame([3.0], $this->slept);
    }

    public function testServerErrorsAreRetriedThenThrown(): void
    {
        $hr = $this->client(['max_retries' => 2]);
        $this->t->json(500, ['error' => ['code' => 'server_error', 'message' => 'x']]);
        $this->t->json(502, ['error' => ['code' => 'server_error', 'message' => 'x']]);
        $this->t->json(503, ['error' => ['code' => 'server_error', 'message' => 'x']]);
        $this->expectException(ServerException::class);
        try {
            $hr->reference->status();
        } finally {
            self::assertCount(3, $this->t->requests);
            self::assertCount(2, $this->slept);
        }
    }

    public function testConnectionErrorsAreRetried(): void
    {
        $hr = $this->client();
        $this->t->fail(new ConnectionException('reset'));
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->reference->countries();
        self::assertCount(2, $this->t->requests);
    }

    public function testAPostIsNotRetriedOnAServerError(): void
    {
        $hr = $this->client();
        $this->t->json(500, ['error' => ['code' => 'server_error', 'message' => 'x']]);
        $this->expectException(ServerException::class);
        try {
            $hr->webhooks->create('https://example.com/hook');
        } finally {
            self::assertCount(1, $this->t->requests);
        }
    }

    public function testWebhookCreateSendsJson(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => ['id' => 'wh_1', 'secret' => 's'], 'meta' => []]);
        $hr->webhooks->create('https://example.com/hook', ['result.final', 'race.abandoned'], 'SE');
        $req = $this->t->requests[0];
        self::assertSame('POST', $req['method']);
        self::assertSame('application/json', $req['headers']['Content-Type']);
        self::assertSame(['url' => 'https://example.com/hook', 'events' => ['result.final', 'race.abandoned'], 'country' => 'SE'], json_decode((string) $req['body'], true));
    }

    public function testRatingsUseTheApiParameterNames(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->ratings->horses(country: 'FR', minFigures: 3);
        self::assertSame(['country' => 'FR', 'min_figures' => '3'], $this->t->query());
    }

    public function testDriversAndTrainersShareOneShape(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $this->t->json(200, ['data' => [], 'meta' => []]);
        $hr->drivers->starts('hr_dr_1', '2026-01-01', '2026-01-31');
        $hr->trainers->get('hr_tr_1');
        self::assertSame('/v1/drivers/hr_dr_1/starts', $this->t->path(0));
        self::assertSame(['from' => '2026-01-01', 'to' => '2026-01-31'], $this->t->query(0));
        self::assertSame('/v1/trainers/hr_tr_1', $this->t->path(1));
    }

    public function testArchiveDownloadReturnsTheFile(): void
    {
        $hr = $this->client();
        $this->t->raw(200, "race_id,country\nhr_rc_1,SE\n", ['Content-Type' => 'text/csv']);
        self::assertStringStartsWith('race_id,country', $hr->archive->downloadDay('2025-06-01', 'csv', 'SE'));
        self::assertSame(['format' => 'csv', 'country' => 'SE'], $this->t->query());
        self::assertSame('/v1/archive/days/2025-06-01', $this->t->path());
    }

    public function testArchiveDayRacesReadsNdjson(): void
    {
        $hr = $this->client();
        $this->t->raw(200, "{\"id\":\"a\"}\n{\"id\":\"b\"}\n");
        self::assertSame(['a', 'b'], array_map(fn($r) => $r['id'], iterator_to_array($hr->archive->dayRaces('2025-06-01'))));
    }

    public function testEveryResultGoes31DaysAtATime(): void
    {
        $hr = $this->client();
        $this->t->json(200, ['data' => [['id' => 'a']], 'meta' => []]);
        $this->t->json(200, ['data' => [['id' => 'b']], 'meta' => []]);
        $ids = [];
        foreach ($hr->archive->everyResult('2025-01-01', new \DateTimeImmutable('2025-02-10'), 'SE') as $race) {
            $ids[] = $race['id'];
        }
        self::assertSame(['a', 'b'], $ids);
        self::assertSame(['from' => '2025-01-01', 'to' => '2025-01-31', 'country' => 'SE'], $this->t->query(0));
        self::assertSame(['from' => '2025-02-01', 'to' => '2025-02-10', 'country' => 'SE'], $this->t->query(1));
    }
}
