<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Results: every finisher with place, km time, odds and prize, and every non-finisher with its reason.
 */
final class Results extends Resource
{
    /**
     * GET /v1/results: the results of a day (Live: the last 30 days).
     *
     * @param string|\DateTimeInterface|null $date
     * @param string|list<string>|null       $country
     */
    public function list(string|\DateTimeInterface|null $date = null, string|array|null $country = null, ?string $racecourse = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/results', compact('date', 'country', 'racecourse', 'limit', 'cursor', 'page'));
    }

    /**
     * GET /v1/results/yesterday: yesterday's results, every runner. Free plan.
     *
     * @param string|list<string>|null $country
     */
    public function yesterday(string|array|null $country = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/results/yesterday', compact('country', 'limit', 'cursor', 'page'));
    }

    /**
     * GET /v1/results/latest: the newest results, as they land.
     *
     * @param string|\DateTimeInterface|null $since
     * @param string|list<string>|null       $country
     */
    public function latest(string|\DateTimeInterface|null $since = null, string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/results/latest', compact('since', 'country', 'limit'));
    }

    /** GET /v1/results/{race}: one race's result. */
    public function get(string $race): Response
    {
        return $this->call('/v1/results/{race}', ['race' => $race]);
    }
}
