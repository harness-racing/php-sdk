<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * The archive: results and meetings as far back as held, whole days as files, and search. Archive plan and up.
 */
final class Archive extends Resource
{
    public const FORMATS = ['json', 'csv', 'ndjson', 'csv.gz', 'ndjson.gz'];

    /**
     * GET /v1/archive/results: every result between two days, at most 31 days a call.
     * For longer, use {@see everyResult()}.
     *
     * @param string|list<string>|null $country
     */
    public function results(string|\DateTimeInterface $from, string|\DateTimeInterface $to, string|array|null $country = null, ?string $racecourse = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/archive/results', compact('from', 'to', 'country', 'racecourse', 'limit', 'cursor', 'page'));
    }

    /**
     * Every result between two days, however far apart: results() 31 days at a time, fetched as you go.
     *
     * @param string|list<string>|null $country
     *
     * @return \Generator<int, mixed>
     */
    public function everyResult(string|\DateTimeInterface $from, string|\DateTimeInterface $to, string|array|null $country = null, ?string $racecourse = null): \Generator
    {
        [$at, $last] = array_map(fn($d) => new \DateTimeImmutable(is_string($d) ? $d : $d->format('Y-m-d'), new \DateTimeZone('UTC')), [$from, $to]);
        while ($at <= $last) {
            $end = min($last, $at->modify('+30 days'));
            foreach ($this->results($at->format('Y-m-d'), $end->format('Y-m-d'), $country, $racecourse)->items() as $race) {
                yield $race;
            }
            $at = $end->modify('+1 day');
        }
    }

    /**
     * GET /v1/archive/meetings: every meeting between two days, with its race count.
     *
     * @param string|list<string>|null $country
     */
    public function meetings(string|\DateTimeInterface $from, string|\DateTimeInterface $to, string|array|null $country = null, ?string $racecourse = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/archive/meetings', compact('from', 'to', 'country', 'racecourse', 'limit', 'cursor', 'page'));
    }

    /**
     * GET /v1/archive/days/{date}?format=json: a day's counts and the addresses of its files.
     *
     * @param string|list<string>|null $country
     */
    public function day(string|\DateTimeInterface $date, string|array|null $country = null): Response
    {
        return $this->call('/v1/archive/days/{date}', ['date' => $date, 'format' => 'json', 'country' => $country]);
    }

    /**
     * GET /v1/archive/days/{date}: one whole day as a file, every country in one call. CSV is a row per runner,
     * NDJSON a race a line as /v1/results gives it; add .gz for it gzipped.
     *
     * @param string                   $format one of {@see FORMATS} but json
     * @param string|list<string>|null $country
     * @param string|null              $saveTo write the file here and return its path; null returns the body
     *
     * @return string the body, or the path it was saved to
     */
    public function downloadDay(string|\DateTimeInterface $date, string $format = 'csv', string|array|null $country = null, ?string $saveTo = null): string
    {
        if (!in_array($format, self::FORMATS, true) || $format === 'json') {
            throw new \InvalidArgumentException('format is csv, ndjson, csv.gz or ndjson.gz; for the counts use day().');
        }
        $r = $this->client->download('/v1/archive/days/{date}', ['date' => $date, 'format' => $format, 'country' => $country]);
        if ($r->status >= 400) {
            throw \HarnessRacing\Exception\ApiException::fromResponse($r);
        }
        if ($saveTo === null) {
            return $r->body;
        }
        if (@file_put_contents($saveTo, $r->body) === false) {
            throw new \RuntimeException("Could not write $saveTo.");
        }
        return $saveTo;
    }

    /**
     * Every race of a day from its NDJSON file, one at a time (a whole day in one call, light on memory).
     *
     * @param string|list<string>|null $country
     *
     * @return \Generator<int, array<string, mixed>>
     */
    public function dayRaces(string|\DateTimeInterface $date, string|array|null $country = null): \Generator
    {
        $body = $this->downloadDay($date, 'ndjson', $country);
        foreach (preg_split('~\R~', $body) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            $race = json_decode($line, true);
            if (is_array($race)) {
                yield $race;
            }
        }
    }

    /**
     * GET /v1/search: find horses, drivers, trainers and racecourses by name (at least 3 letters).
     *
     * @param string|null              $type    horse, driver, trainer or racecourse
     * @param string|list<string>|null $country
     */
    public function search(string $q, ?string $type = null, string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/search', compact('q', 'type', 'country', 'limit'));
    }
}
