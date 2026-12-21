<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

use HarnessRacing\Http\HttpResponse;

/**
 * The API answered with an error. Every error has the same shape: a machine code, a message written for people, a link
 * to the documentation, and sometimes more (the plan that opens an endpoint, the parameters an endpoint takes).
 */
class ApiException extends HarnessRacingException
{
    /**
     * @param array<string, mixed> $error the error object as the API sent it
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $error,
        public readonly ?string $requestId,
        public readonly ?HttpResponse $response = null,
    ) {
        parent::__construct($message, $status);
    }

    /** The documentation page for this error. */
    public function docs(): ?string
    {
        return isset($this->error['docs']) ? (string) $this->error['docs'] : null;
    }

    /**
     * Maps an error answer to the most specific exception.
     */
    public static function fromResponse(HttpResponse $r): self
    {
        $json = json_decode($r->body, true);
        $err = is_array($json) && is_array($json['error'] ?? null) ? $json['error'] : [];
        $code = (string) ($err['code'] ?? 'http_' . $r->status);
        $msg = (string) ($err['message'] ?? ('The API answered HTTP ' . $r->status . '.'));
        $id = $r->header('x-request-id');
        $args = [$msg . ($id ? " (request $id)" : ''), $r->status, $code, $err, $id, $r];

        return match (true) {
            $r->status === 401 => new AuthenticationException(...$args),
            $code === 'upgrade_required' || $r->status === 403 => new UpgradeRequiredException(...$args),
            $r->status === 404 => new NotFoundException(...$args),
            $code === 'quota_exceeded' => new QuotaExceededException(...$args),
            $r->status === 429 => new RateLimitException(...$args),
            $r->status === 400 || $r->status === 422 => new ValidationException(...$args),
            $code === 'not_ready' => new NotReadyException(...$args),
            $r->status >= 500 => new ServerException(...$args),
            default => new self(...$args),
        };
    }
}
