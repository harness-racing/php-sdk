<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * Every exception the SDK throws extends this one, so one catch covers them all.
 */
class HarnessRacingException extends \RuntimeException
{
}
