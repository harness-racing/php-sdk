<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Racecards and races: the fields before the off, every runner with post, driver, trainer and equipment. Live plan and up.
 */
final class Racecards extends Resource
{
    /**
     * GET /v1/racecards: the cards of a day, race by race.
     *
     * @param string|\DateTimeInterface|null $date
     * @param string|list<string>|null       $country
     */
    public function list(string|\DateTimeInterface|null $date = null, string|array|null $country = null, ?string $racecourse = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/racecards', compact('date', 'country', 'racecourse', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/races/{id}: one race, card or result, with every runner. */
    public function race(string $id): Response
    {
        return $this->call('/v1/races/{id}', ['id' => $id]);
    }

    /** GET /v1/races/{id}/runners: the runners of one race. */
    public function runners(string $id): Response
    {
        return $this->call('/v1/races/{id}/runners', ['id' => $id]);
    }
}
