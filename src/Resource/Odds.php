<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Win prices, their history before the off, and the biggest movers. Live plan and up.
 */
final class Odds extends Resource
{
    /** GET /v1/odds/{race}: every runner's win price: the latest before the off, the final once run, and how far it moved. */
    public function get(string $race): Response
    {
        return $this->call('/v1/odds/{race}', ['race' => $race]);
    }

    /** GET /v1/odds/{race}/history: every win price read for a race, runner by runner (every 5 minutes in its last hour,
     * kept when it moves, then the final price). */
    public function history(string $race): Response
    {
        return $this->call('/v1/odds/{race}/history', ['race' => $race]);
    }

    /**
     * GET /v1/odds/movers: runners whose win price moved most in the last hour, across races off in the next 3 hours.
     *
     * @param string|list<string>|null $country
     */
    public function movers(string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/odds/movers', compact('country', 'limit'));
    }
}
