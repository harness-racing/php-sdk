<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Drivers ($client->drivers) and trainers ($client->trainers): the same calls for both. Archive plan and up.
 */
final class People extends Resource
{
    /**
     * @param string $kind drivers or trainers
     */
    public function __construct(\HarnessRacing\Client $client, private readonly string $kind)
    {
        parent::__construct($client);
    }

    /**
     * GET /v1/drivers or /v1/trainers: by country, with their starts and wins.
     *
     * @param string|list<string>|null $country
     */
    public function list(string|array|null $country = null, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call("/v1/{$this->kind}", compact('country', 'limit', 'cursor', 'page'));
    }

    /** GET /v1/drivers/{id} or /v1/trainers/{id}: a profile and record. */
    public function get(string $id): Response
    {
        return $this->call("/v1/{$this->kind}/{id}", ['id' => $id]);
    }

    /** GET /v1/drivers/{id}/starts or /v1/trainers/{id}/starts: every runner driven or sent out between two days, newest first. */
    public function starts(string $id, string|\DateTimeInterface $from, string|\DateTimeInterface $to, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call("/v1/{$this->kind}/{id}/starts", compact('id', 'from', 'to', 'limit', 'cursor', 'page'));
    }
}
