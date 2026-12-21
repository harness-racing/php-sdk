<?php
// Yesterday's Swedish results, every runner: works on the free key.
// Run: HARNESS_RACING_API_KEY=your-key php examples/01-quickstart.php

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

foreach ($hr->results->yesterday(country: 'SE')->items() as $race) {
    printf("%s %s R%d %s, %d m\n", $race['date'], $race['racecourse']['name'], $race['number'], $race['name'] ?? '', $race['distance_m'] ?? 0);
    foreach ($race['runners'] as $r) {
        printf("   %-3s %2d %-24s km %-7s odds %s\n", $r['place'] ?? '-', $r['number'], $r['horse']['name'], $r['km_time'] ?? '', $r['odds'] ?? '');
    }
}
