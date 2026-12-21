<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * The Swedish tote's pool games (V75, V85, V86, V64, V65, GS75, V5, V4, V3): legs, winning numbers and payouts.
 */
final class Games extends Resource
{
    /**
     * GET /v1/games: the pool games of a day (yesterday by default). Free plan reads yesterday, Live the last 30 days,
     * Archive and above any day; payouts, turnover and winning systems are on Analyst.
     *
     * @param string|\DateTimeInterface|null $date
     * @param string|list<string>|null       $type    V75, V85, V86, V64, V65, GS75, V5, V4 or V3
     * @param string|list<string>|null       $country
     */
    public function list(string|\DateTimeInterface|null $date = null, string|array|null $type = null, string|array|null $country = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/games', compact('date', 'type', 'country', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/games/{id}: one game with its legs, pool and payouts. Free plan. */
    public function get(string $id): Response
    {
        return $this->call('/v1/games/{id}', ['id' => $id]);
    }

    /** GET /v1/games/{id}/form: every leg with its runners: form line, days off, the driver's last 30 days, the trainer's
     * season, the odds now; on Analyst also speed figures and each runner's share of the pool. Live plan and up. */
    public function form(string $id): Response
    {
        return $this->call('/v1/games/{id}/form', ['id' => $id]);
    }
}
