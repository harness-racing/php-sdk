<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Horses: one id each across every country they race in. Archive plan and up.
 */
final class Horses extends Resource
{
    /**
     * GET /v1/horses: horses by country, sex or year of birth.
     *
     * @param string|list<string>|null $country
     * @param string|null              $sex     mare, gelding or stallion
     */
    public function list(string|array|null $country = null, ?int $born = null, ?string $sex = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/horses', compact('country', 'born', 'sex', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/horses/{id}: a horse's profile with its record and best km time. */
    public function get(string $id): Response
    {
        return $this->call('/v1/horses/{id}', ['id' => $id]);
    }

    /** GET /v1/horses/{id}/starts: every start of its career, newest first, with place, driver and km time. */
    public function starts(string $id, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/horses/{id}/starts', compact('id', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/horses/{id}/earnings: prize money year by year, with starts and wins. */
    public function earnings(string $id): Response
    {
        return $this->call('/v1/horses/{id}/earnings', ['id' => $id]);
    }
}
