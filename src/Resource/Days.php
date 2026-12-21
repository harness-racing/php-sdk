<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * The race-day bundle: every meeting of a day with its full card in one call. Live plan and up.
 */
final class Days extends Resource
{
    /**
     * GET /v1/days: each meeting, each race and every runner with its form line, days since its last start and, before
     * the off, the latest win price. In place of meetings, racecards, results and horses one by one. At most 10 meetings a page.
     *
     * @param string|\DateTimeInterface|null $date
     * @param string|list<string>|null       $country
     */
    public function get(string|\DateTimeInterface|null $date = null, string|array|null $country = null, ?string $racecourse = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/days', compact('date', 'country', 'racecourse', 'limit', 'cursor', 'page'));
    }
}
