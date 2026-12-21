<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Horse ratings, built each night from speed figures. Analyst plan.
 */
final class Ratings extends Resource
{
    /**
     * GET /v1/ratings/horses: one comparable rating for every horse still racing (the average of its best 3 of its last
     * 6 figures in a year), highest first; by country, or one horse alone.
     *
     * @param string|list<string>|null $country     where the horse last ran
     * @param string|null              $horse       one horse id: its rating alone
     * @param int|null                 $active      only horses that ran in this many days, 7 to 730 (180 by default)
     * @param int|null                 $minFigures  figures the rating rests on, 2 to 6 (2 by default)
     */
    public function horses(string|array|null $country = null, ?string $horse = null, ?int $active = null, ?int $minFigures = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/ratings/horses', ['country' => $country, 'horse' => $horse, 'active' => $active, 'min_figures' => $minFigures, 'limit' => $limit, 'cursor' => $cursor, 'page' => $page]);
    }
}
