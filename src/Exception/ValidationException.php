<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 400 or 422: a parameter is missing, malformed or not one the endpoint takes. {@see allowed()} lists the ones it does.
 */
class ValidationException extends ApiException
{
    /** @return list<string> */
    public function allowed(): array
    {
        return array_values(array_map('strval', (array) ($this->error['allowed'] ?? [])));
    }
}
