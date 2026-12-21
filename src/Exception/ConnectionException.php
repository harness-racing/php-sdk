<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * No answer came back: DNS, TLS, a dropped connection or the timeout. Retried by the client before it is thrown.
 */
class ConnectionException extends HarnessRacingException
{
}
