<?php
// Every error is its own exception, and every answer says what is left of your limits.

require __DIR__ . '/../vendor/autoload.php';

use HarnessRacing\Exception\{ApiException, NotFoundException, QuotaExceededException, UpgradeRequiredException};

$hr = new HarnessRacing\Client(options: ['max_retries' => 3, 'timeout' => 20]);

try {
    $speed = $hr->stats->raceSpeed('hr_rc_7kq2wm9fx');
} catch (UpgradeRequiredException $e) {
    echo "Speed figures are on the {$e->planNeeded()} plan: https://harnessracingapi.com/pricing\n";
} catch (NotFoundException $e) {
    echo "No such race.\n";
} catch (QuotaExceededException $e) {
    echo "Today's calls are spent; more on {$e->planNeeded()}.\n";
} catch (ApiException $e) {
    echo "{$e->errorCode}: {$e->getMessage()} (see {$e->docs()})\n";
}

$usage = $hr->account->usage();
$limit = $hr->lastRateLimit();
echo "Calls left this minute: {$limit?->remaining}, today: {$limit?->quotaRemaining}\n";
