<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 401: no key, or a key that is not (or no longer) valid. A free key takes a minute at https://harnessracingapi.com/account.
 */
class AuthenticationException extends ApiException
{
}
