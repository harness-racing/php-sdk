<?php
// A season of results for a backtest: one file per day, read race by race (Archive plan).
// How did the favourite do at each racecourse?

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

$tally = [];
$day = new DateTimeImmutable('2025-06-01');
$end = new DateTimeImmutable('2025-06-30');
for (; $day <= $end; $day = $day->modify('+1 day')) {
    foreach ($hr->archive->dayRaces($day, country: 'FR') as $race) {
        $runners = array_filter($race['runners'] ?? [], fn($r) => isset($r['odds']) && $r['odds'] > 0);
        if (!$runners) continue;
        usort($runners, fn($a, $b) => $a['odds'] <=> $b['odds']);
        $course = $race['racecourse']['name'];
        $tally[$course]['races'] = ($tally[$course]['races'] ?? 0) + 1;
        $tally[$course]['fav_won'] = ($tally[$course]['fav_won'] ?? 0) + (($runners[0]['place'] ?? null) === 1 ? 1 : 0);
    }
}
uasort($tally, fn($a, $b) => $b['races'] <=> $a['races']);
foreach (array_slice($tally, 0, 15, true) as $course => $t) {
    printf("%-22s %4d races, favourite won %4.1f%%\n", $course, $t['races'], 100 * $t['fav_won'] / $t['races']);
}

// or save the files as they are, for pandas, DuckDB or a spreadsheet:
// $hr->archive->downloadDay('2025-06-01', 'csv.gz', saveTo: '/tmp/2025-06-01.csv.gz');
