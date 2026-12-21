<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 429 rate_limited: too many calls this minute. The client waits and retries by itself (Retry-After); this is thrown
 * only when the retries run out.
 */
class RateLimitException extends ApiException
{
    /** Seconds the API asked to wait. */
    public function retryAfter(): ?int
    {
        $v = $this->response?->header('retry-after');
        return $v === null ? null : (int) $v;
    }
}
