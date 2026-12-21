<?php

declare(strict_types=1);

namespace HarnessRacing;

/**
 * The key's limits as the last answer reported them (X-RateLimit-* and X-Quota-Remaining). A house or unlimited key reads null.
 */
final class RateLimit
{
    public function __construct(
        public readonly ?int $limit,
        public readonly ?int $remaining,
        public readonly ?\DateTimeImmutable $resetsAt,
        public readonly ?int $quotaRemaining,
    ) {
    }

    /** @param callable(string): ?string $header */
    public static function fromHeaders(callable $header): self
    {
        $int = static function (?string $v): ?int {
            return $v === null || !is_numeric($v) ? null : (int) $v;
        };
        $reset = $int($header('x-ratelimit-reset'));

        return new self(
            $int($header('x-ratelimit-limit')),
            $int($header('x-ratelimit-remaining')),
            $reset !== null ? (new \DateTimeImmutable('@' . $reset)) : null,
            $int($header('x-quota-remaining')),
        );
    }
}
