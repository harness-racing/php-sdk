<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Countries, racecourses, coverage and the API's status. Free on every plan.
 */
final class Reference extends Resource
{
    /** GET /v1/countries: every country held, with its racecourses and how far back its results go. */
    public function countries(): Response
    {
        return $this->call('/v1/countries');
    }

    /** GET /v1/countries/{code}: one country, by its two-letter code (SE, FR, US). */
    public function country(string $code): Response
    {
        return $this->call('/v1/countries/{code}', ['code' => strtoupper($code)]);
    }

    /**
     * GET /v1/racecourses: every racecourse, one id each however a source spells it.
     *
     * @param string|list<string>|null $country
     */
    public function racecourses(string|array|null $country = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/racecourses', compact('country', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/racecourses/{id}: one racecourse, with its country, time zone and position. */
    public function racecourse(string $id): Response
    {
        return $this->call('/v1/racecourses/{id}', ['id' => $id]);
    }

    /**
     * GET /v1/coverage: races, results and fields held, country by country and season by season.
     *
     * @param string|list<string>|null $country
     */
    public function coverage(string|array|null $country = null): Response
    {
        return $this->call('/v1/coverage', compact('country'));
    }

    /** GET /v1/status: whether the API and each country's data are up to date. */
    public function status(): Response
    {
        return $this->call('/v1/status');
    }
}
