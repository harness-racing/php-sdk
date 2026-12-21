<?php
// Yesterday's V75, V85 and V86: legs, winning numbers and payouts (payouts on the Analyst plan).

require __DIR__ . '/../vendor/autoload.php';

$hr = new HarnessRacing\Client();

foreach ($hr->games->list(type: ['V75', 'V85', 'V86']) as $game) {
    echo "{$game['type']} {$game['date']}\n";
    foreach ($game['legs'] as $leg) {
        echo "  leg {$leg['leg']}: {$leg['race']['racecourse']['name']} R{$leg['race']['number']}, winners " . json_encode($leg['winners'] ?? []) . "\n";
    }
    foreach ($game['payouts']['tiers'] ?? [] as $t) {
        echo "  {$t['correct']} correct: {$t['payout']} {$game['payouts']['currency']} ({$t['winning_systems']} systems)\n";
    }
}
