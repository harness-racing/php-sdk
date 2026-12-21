<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 5xx: something went wrong on the API's side. It is logged there; the client retries before this is thrown.
 */
class ServerException extends ApiException
{
}
