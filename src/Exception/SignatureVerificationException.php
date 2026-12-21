<?php

declare(strict_types=1);

namespace HarnessRacing\Exception;

/**
 * A webhook delivery whose X-Signature does not match its body and your secret, or is too old to trust.
 */
class SignatureVerificationException extends HarnessRacingException
{
}
