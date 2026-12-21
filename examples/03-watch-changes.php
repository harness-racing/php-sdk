<?php
// Scratchings, driver changes, off times and results as they happen, without fetching whole days again.

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

$hr->changes->watch(function (array $c): void {
    $what = implode(', ', $c['kinds']);
    echo "{$c['changed_at']} {$c['racecourse']['name']} R{$c['number']}: $what";
    if ($c['scratched']) echo ' | scratched ' . implode(', ', $c['scratched']);
    if ($c['driver_changed']) echo ' | new driver on ' . implode(', ', $c['driver_changed']);
    if ($c['off_was']) echo " | off was {$c['off_was']}, now {$c['off']}";
    echo "\n";
}, country: 'SE', every: 60);
