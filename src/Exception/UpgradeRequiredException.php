<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 403: the endpoint, or the day asked for, is on a bigger plan than the key's. {@see planNeeded()} names the plan that opens it.
 */
class UpgradeRequiredException extends ApiException
{
    public function planNeeded(): ?string
    {
        $p = $this->error['plan_needed'] ?? ($this->error['plan'] ?? null);
        return $p === null ? null : (string) $p;
    }
}
