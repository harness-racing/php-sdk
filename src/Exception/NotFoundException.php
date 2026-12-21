<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * 404: no race, horse, meeting or person with that id, or no such path.
 */
class NotFoundException extends ApiException
{
}
