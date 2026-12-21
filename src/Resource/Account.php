<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Your key's own figures.
 */
final class Account extends Resource
{
    /** GET /v1/usage: calls made today and this month, the plan and its limits. */
    public function usage(): Response
    {
        return $this->call('/v1/usage');
    }
}
