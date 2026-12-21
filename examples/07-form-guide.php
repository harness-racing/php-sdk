<?php
// A form guide for one race, and the top-rated horses in a country (Analyst plan).

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

$race = $hr->racecards->list(date: 'tomorrow', country: 'SE')->items(1)->current();
echo "{$race['racecourse']['name']} R{$race['number']} {$race['name']}\n";
foreach ($hr->stats->formGuide($race['id']) as $r) {
    printf("  %2d %-24s form %-10s last figure %3s, driver wins %4.1f%%, post wins %4.1f%%\n",
        $r['number'], $r['horse']['name'], $r['form'], $r['last_figure'] ?? '-', $r['driver_win_rate'] ?? 0, $r['post_win_share'] ?? 0);
}

echo "\nTop rated in Sweden:\n";
foreach ($hr->ratings->horses(country: 'SE', minFigures: 3)->items(10) as $h) {
    printf("  %2d %-24s %3d (best %d, %d figures, last ran %s)\n", $h['rank'], $h['horse']['name'], $h['rating'], $h['best'], $h['figures'], $h['last_run']);
}
