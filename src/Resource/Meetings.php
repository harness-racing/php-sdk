<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Race meetings: one racecourse on one local day. Live plan and up.
 */
final class Meetings extends Resource
{
    /**
     * GET /v1/meetings: the meetings of a day.
     *
     * @param string|\DateTimeInterface|null $date     YYYY-MM-DD, today (the default), yesterday or tomorrow
     * @param string|list<string>|null       $country
     */
    public function list(string|\DateTimeInterface|null $date = null, string|array|null $country = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/meetings', compact('date', 'country', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/meetings/{id}: one meeting with its races. */
    public function get(string $id): Response
    {
        return $this->call('/v1/meetings/{id}', ['id' => $id]);
    }
}
