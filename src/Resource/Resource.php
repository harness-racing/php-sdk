<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Client;
use HarnessRacing\Response;

/**
 * @internal the base of every resource: one client, one call helper
 */
abstract class Resource
{
    public function __construct(protected readonly Client $client)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function call(string $path, array $params = []): Response
    {
        return $this->client->request('GET', $path, $params);
    }
}
