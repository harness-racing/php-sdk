<?php
// Tonight's card in one call: every meeting, race and runner with its form line and the latest price.

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

foreach ($hr->days->get(date: 'today', country: ['SE', 'NO'])->items() as $meeting) {
    echo "\n== {$meeting['racecourse']['name']} ({$meeting['country']}), first off {$meeting['first_off']}\n";
    foreach ($meeting['card'] as $race) {
        echo "  R{$race['number']} {$race['off']}\n";
        foreach ($race['runners'] as $r) {
            printf("    %2d %-24s form %-10s last run %s days ago, price %s\n", $r['number'], $r['horse']['name'], $r['form_line'] ?? '', $r['days_since'] ?? '?', $r['odds_now'] ?? '-');
        }
    }
}
