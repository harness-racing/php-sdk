<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * What changed since a time: new cards, scratchings, driver changes, off times, results in and results amended. Live plan and up.
 */
final class Changes extends Resource
{
    public const KINDS = ['card', 'result', 'scratching', 'driver_change', 'off_time', 'result_amended', 'runners'];

    /**
     * GET /v1/changes: every race that changed since a time, oldest first. At most 24 hours back.
     *
     * @param string|\DateTimeInterface|null $since   15 minutes ago when left out
     * @param string|list<string>|null       $country
     * @param string|null                    $kind    one of {@see KINDS}
     */
    public function since(string|\DateTimeInterface|null $since = null, string|array|null $country = null, ?string $racecourse = null, ?string $kind = null, ?int $limit = null, ?string $cursor = null): Response
    {
        return $this->call('/v1/changes', compact('since', 'country', 'racecourse', 'kind', 'limit', 'cursor'));
    }

    /**
     * Polls /v1/changes and hands each changed race to $onChange, asking from meta.next_since each time so nothing is
     * seen twice or missed. Return false from $onChange to stop.
     *
     * @param callable(array<string, mixed>): (bool|void) $onChange
     * @param string|list<string>|null                     $country
     * @param float                                        $every   seconds between polls (the data moves about every minute)
     * @param float|null                                   $for     stop after this many seconds; null runs until $onChange returns false
     */
    public function watch(callable $onChange, string|array|null $country = null, ?string $kind = null, float $every = 60.0, ?float $for = null, string|\DateTimeInterface|null $since = null): void
    {
        $end = $for === null ? null : microtime(true) + $for;
        while (true) {
            $r = $this->since($since, $country, null, $kind);
            foreach ($r->items() as $change) {
                if ($onChange($change) === false) {
                    return;
                }
            }
            $since = (string) ($r->meta['next_since'] ?? gmdate('Y-m-d\TH:i:s\Z'));
            if ($end !== null && microtime(true) + $every > $end) {
                return;
            }
            usleep((int) round($every * 1e6));
        }
    }
}
