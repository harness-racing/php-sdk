<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 503 not_ready: a figure built nightly (ratings, statistics) is not built yet. Ask again later.
 */
class NotReadyException extends ApiException
{
}
