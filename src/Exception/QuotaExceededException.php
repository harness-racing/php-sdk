<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 429 quota_exceeded: the key's calls for the day are spent. Never retried: the quota resets at midnight UTC, or at once
 * on a bigger plan ({@see planNeeded()}).
 */
class QuotaExceededException extends RateLimitException
{
    public function planNeeded(): ?string
    {
        $p = $this->error['plan_needed'] ?? ($this->error['plan'] ?? null);
        return $p === null ? null : (string) $p;
    }
}
