<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Webhooks: results pushed to your https address the moment they are final, signed. Live plan and up; up to 10.
 * Check each delivery with {@see \HarnessRacing\Webhook\Signature::verify()}.
 */
final class Webhooks extends Resource
{
    public const EVENTS = ['result.final', 'race.abandoned', 'odds.final'];

    /** GET /v1/hooks: your webhooks and their state. */
    public function list(): Response
    {
        return $this->call('/v1/hooks');
    }

    /**
     * POST /v1/hooks: start sending to an address. The answer carries the secret that signs every delivery: keep it.
     *
     * @param string|list<string>|null $events  any of {@see EVENTS}; result.final when left out
     * @param string|list<string>|null $country every country when left out
     */
    public function create(string $url, string|array|null $events = null, string|array|null $country = null): Response
    {
        return $this->client->request('POST', '/v1/hooks', [], ['url' => $url, 'events' => $events, 'country' => $country]);
    }

    /** DELETE /v1/hooks/{id}: stop sending to an address. */
    public function delete(string $id): Response
    {
        return $this->client->request('DELETE', '/v1/hooks/{id}', ['id' => $id]);
    }

    /** POST /v1/hooks/{id}/test: send a real recent result to the address now, signed as usual. */
    public function test(string $id): Response
    {
        return $this->client->request('POST', '/v1/hooks/{id}/test', ['id' => $id], []);
    }

    /** GET /v1/hooks/{id}/deliveries: each delivery to an address, with its answer and tries. */
    public function deliveries(string $id, ?int $limit = null, ?string $cursor = null, ?int $page = null): Response
    {
        return $this->call('/v1/hooks/{id}/deliveries', compact('id', 'limit', 'cursor', 'page'));
    }
}
