<h1 align="center">Harness Racing API: PHP SDK</h1>

<p align="center">
  <strong>The official PHP client for the <a href="https://harnessracingapi.com">Harness Racing API</a>.</strong><br>
  Trotting and pacing racecards, results, odds, pool games, horse ratings and statistics from 19 countries,<br>
  over a million races back to the 1980s, with webhooks, live streaming and whole-day archive files.
</p>

<p align="center">
  <a href="https://packagist.org/packages/harness-racing/php-sdk"><img src="https://img.shields.io/packagist/v/harness-racing/php-sdk.svg?label=packagist" alt="Latest version"></a>
  <a href="https://packagist.org/packages/harness-racing/php-sdk"><img src="https://img.shields.io/packagist/dt/harness-racing/php-sdk.svg" alt="Downloads"></a>
  <a href="https://github.com/harness-racing/php-sdk/actions/workflows/tests.yml"><img src="https://github.com/harness-racing/php-sdk/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/packagist/php-v/harness-racing/php-sdk.svg" alt="PHP 8.1+">
  <a href="LICENSE"><img src="https://img.shields.io/badge/licence-MIT-blue.svg" alt="MIT licence"></a>
</p>

<p align="center">
  <a href="https://harnessracingapi.com">Website</a> ·
  <a href="https://harnessracingapi.com/documentation">Documentation</a> ·
  <a href="https://harnessracingapi.com/pricing">Plans</a> ·
  <a href="https://harnessracingapi.com/account">Get a free key</a> ·
  <a href="https://harnessracingapi.com/status">Status</a>
</p>

---

```php
$hr = new HarnessRacing\Client('your-key');

foreach ($hr->results->yesterday(country: 'SE')->items() as $race) {
    echo "{$race['racecourse']['name']} R{$race['number']}: {$race['runners'][0]['horse']['name']} won\n";
}
```

## Contents

- [Why this SDK](#why-this-sdk)
- [What the API covers](#what-the-api-covers)
- [Install](#install)
- [Quick start](#quick-start)
- [Plans and what each opens](#plans-and-what-each-opens)
- [Guide](#guide): [racecards](#racecards-and-the-race-day-bundle) · [results](#results) · [what changed](#what-changed-since-a-time) · [odds](#odds) · [pool games](#pool-games-v75-v85-v86) · [archive](#the-archive-and-backtesting) · [horses and people](#horses-drivers-and-trainers) · [ratings and statistics](#ratings-and-statistics) · [webhooks](#webhooks) · [live stream](#the-live-stream)
- [Every endpoint](#every-endpoint)
- [Pagination](#pagination)
- [Errors](#errors)
- [Retries, timeouts and rate limits](#retries-timeouts-and-rate-limits)
- [Configuration](#configuration)
- [Laravel and Symfony](#laravel-and-symfony)
- [Testing your own code](#testing-your-own-code)
- [AI assistants and MCP](#ai-assistants-and-mcp)
- [FAQ](#faq)

## Why this SDK

- **Every endpoint, typed.** All 68 endpoints of API v1, grouped the way you think about racing (`$hr->racecards`, `$hr->results`, `$hr->odds`, `$hr->stats`), with named arguments and PHPDoc your IDE completes.
- **Pagination done for you.** `->items()` walks every page by `next_cursor`, one page at a time, so a season of results never fills memory.
- **Built for production.** Retries with backoff on rate limits, server errors and dropped connections, honouring `Retry-After`. A spent daily quota is never retried. Every exception carries the API's error code, a message written for people, the documentation link and the request id support needs.
- **Real time, three ways.** Signed [webhooks](#webhooks) with a one-line signature check, a [Server-Sent Events stream](#the-live-stream) that reconnects from the last event, and a [changes poller](#what-changed-since-a-time) for scratchings, driver changes and amended results.
- **Backtests in minutes.** A whole day from every country as one [CSV or NDJSON file](#the-archive-and-backtesting), gzipped if you like, read race by race.
- **No dependencies.** ext-curl and ext-json only. PHP 8.1 to 8.4. HTTP/2 and gzip where the server offers them, one connection reused between calls.
- **Tested.** A test suite with a fake transport, so the SDK and your own code run with no network.

## What the API covers

| | |
|---|---|
| **Countries** | Sweden, France, Norway, Finland, Denmark, Belgium, the Netherlands, Germany, Switzerland, Austria, Italy, Spain, Hungary, Ireland, Britain, the United States, Canada, Australia and New Zealand |
| **Depth** | Over a million races at more than 900 racecourses, every runner, history back to the 1980s in the deepest countries ([coverage by country and season](https://harnessracingapi.com/documentation/countries), free to read) |
| **Before the off** | Racecards with every declared runner, post, driver and trainer, and equipment where the card gives it; scratchings and driver changes as they happen; win prices read every 5 minutes in the last hour |
| **After the off** | Place, km time, final odds and prize for every finisher, the reason for every non-finisher, amended results flagged |
| **Pool games** | V75, V85, V86, V64, V65, GS75, V5, V4 and V3: legs, winning numbers and payouts |
| **Horses and people** | One id per horse, driver and trainer across every country they race in, with careers, earnings and starts |
| **Statistics** | Speed figures, nightly horse ratings, form guides, draw bias, start method, par times, track records, breaks, head to head, driver and trainer strike rates and profit, favourites, odds bands, trends |
| **Context** | Weather at the race hour, public holidays, going and temperature where the source gives them |
| **Delivery** | REST, webhooks, Server-Sent Events, whole-day CSV and NDJSON files, an [MCP server](#ai-assistants-and-mcp) for AI assistants |

## Install

```bash
composer require harness-racing/php-sdk
```

Then get a key. The free key takes a minute at **[harnessracingapi.com/account](https://harnessracingapi.com/account)** and reads yesterday's results for every country, every runner.

## Quick start

```php
<?php
require 'vendor/autoload.php';

$hr = new HarnessRacing\Client('your-key');   // or leave it out and set HARNESS_RACING_API_KEY

// yesterday's results in Sweden and Norway, every runner (free key)
foreach ($hr->results->yesterday(country: ['SE', 'NO'])->items() as $race) {
    printf("%s R%d %s\n", $race['racecourse']['name'], $race['number'], $race['name']);
    foreach ($race['runners'] as $r) {
        printf("  %-3s %-24s km %s, odds %s\n", $r['place'] ?? '-', $r['horse']['name'], $r['km_time'] ?? '', $r['odds'] ?? '');
    }
}

// one race in full
$race = $hr->racecards->race('hr_rc_7kq2wm9fx');
echo $race['name'], ' at ', $race['racecourse']['name'], ', ', $race['distance_m'], " m\n";
```

A response behaves like its data (`$race['name']`, `foreach`, `count()`), and also tells you about the call:

```php
$race->requestId();               // quote it to support
$race->cache();                   // "hit" or "build"
$race->meta;                      // paging and notes
$race->rateLimit()->remaining;    // calls left this minute
$race->toArray();                 // plain array
json_encode($race);               // {"data": ..., "meta": ...}
```

More in [`examples/`](examples): the race day, a changes watcher, the live stream, a webhook receiver, a backtest over the archive, a form guide and the pool games.

## Plans and what each opens

| Plan | Opens |
|---|---|
| **Free** | Yesterday's results, every country and runner; countries, racecourses, coverage, status; pool games for yesterday |
| **Live** | Today and the cards ahead, the last 30 days of results, the race-day bundle, changes, odds and price history, game form, webhooks and the live stream |
| **Archive** | The whole history: results and meetings over any span, whole-day files, search, horses, drivers and trainers |
| **Complete** | Live and Archive together |
| **Analyst** | Everything, plus ratings and every statistics endpoint, pool shares and payouts |

Prices and daily limits are at **[harnessracingapi.com/pricing](https://harnessracingapi.com/pricing)**. A call to an endpoint on a bigger plan throws [`UpgradeRequiredException`](#errors), whose `planNeeded()` names the plan that opens it.

## Guide

Every method below maps to one endpoint; the [full list](#every-endpoint) gives each one's plan and what it returns. Country codes are ISO 3166 two-letter codes (`SE`, `FR`, `US`), alone or as an array. Dates take `YYYY-MM-DD`, `today`, `yesterday`, `tomorrow` or any `DateTimeInterface`.

### Racecards and the race-day bundle

```php
// the meetings of a day, then their cards
$meetings = $hr->meetings->list(date: 'today', country: 'FR');
$cards    = $hr->racecards->list(date: 'tomorrow', country: 'SE', racecourse: 'hr_tk_8s2m4xa');
$race     = $hr->racecards->race('hr_rc_7kq2wm9fx');     // card or result, every runner
$runners  = $hr->racecards->runners('hr_rc_7kq2wm9fx');  // saddle cloth order before the off, finishing order after

// or the whole day in one call: every meeting, race and runner, with each horse's
// form line, days since its last start and, before the off, the latest win price
foreach ($hr->days->get(date: 'today', country: ['SE', 'NO'])->items() as $meeting) {
    foreach ($meeting['card'] as $race) {
        foreach ($race['runners'] as $r) {
            echo "{$r['number']} {$r['horse']['name']} {$r['form_line']} {$r['odds_now']}\n";
        }
    }
}
```

### Results

```php
$hr->results->yesterday(country: 'SE');                 // free key
$hr->results->list(date: '2026-12-20', country: 'FR');  // a day (Live: the last 30 days)
$hr->results->get('hr_rc_7kq2wm9fx');                   // one race
$hr->results->latest(since: new DateTime('-10 minutes'), country: 'SE');  // what landed since a moment
```

Each result carries every finisher's place, km time, final odds and prize, every non-finisher's reason, the race's going, weather at the race hour and `field_quality`, which counts the runners carrying each field so you know what you have before you use it.

### What changed since a time

New cards, scratchings, driver changes, moved off times, results in and results amended, oldest first. Ask from `next_since` each time and nothing is seen twice or missed:

```php
$hr->changes->watch(function (array $c) {
    echo implode(',', $c['kinds']), " {$c['racecourse']['name']} R{$c['number']}\n";
    // $c['scratched'], $c['driver_changed'], $c['amended'], $c['off_was']: the saddle numbers and times concerned
}, country: 'SE', every: 60);

// or one call at a time
$page = $hr->changes->since('2026-12-21T18:00:00Z', kind: 'scratching');
$next = $page->meta['next_since'];
```

### Odds

```php
$hr->odds->get($raceId);         // every runner's win price: latest before the off, final once run, and the move
$hr->odds->history($raceId);     // every price read, every 5 minutes in the last hour
$hr->odds->movers(country: 'SE');// the biggest movers across races off in the next 3 hours
```

### Pool games (V75, V85, V86)

```php
foreach ($hr->games->list(type: ['V75', 'V86']) as $game) {
    echo "{$game['type']} {$game['date']}: ", count($game['legs']), " legs\n";
}
$hr->games->get($gameId);   // legs, winning numbers, payouts by number correct (payouts on Analyst)
$hr->games->form($gameId);  // every leg's runners with form, days off, driver and trainer form and the odds now
```

### The archive and backtesting

```php
// results and meetings over any span, as far back as held (Archive plan)
foreach ($hr->archive->results('2024-01-01', '2024-12-31', country: 'SE')->items() as $race) { /* ... */ }
$hr->archive->meetings('2025-01-01', '2025-01-31', country: 'FR');

// a whole day, every country, as one file: one call a day for a backtest
$hr->archive->downloadDay('2025-06-01', 'csv.gz', saveTo: '/data/2025-06-01.csv.gz');   // csv, ndjson, csv.gz, ndjson.gz
foreach ($hr->archive->dayRaces('2025-06-01', country: 'SE') as $race) { /* every race, as /v1/results gives it */ }
$hr->archive->day('2025-06-01');   // the day's counts and file addresses

// find anyone by name
$hr->archive->search('Pommeau', type: 'horse');
```

### Horses, drivers and trainers

```php
$hr->horses->list(country: 'SE', born: 2021, sex: 'mare');
$hr->horses->get($horseId);        // profile, record, best km time
$hr->horses->starts($horseId);     // every start, newest first
$hr->horses->earnings($horseId);   // prize money year by year

$hr->drivers->list(country: 'NO');
$hr->drivers->starts($driverId, '2026-01-01', '2026-06-30');
$hr->trainers->get($trainerId);
```

### Ratings and statistics

Built each night from the whole archive (Analyst plan).

```php
// one comparable rating per horse still racing, highest first
foreach ($hr->ratings->horses(country: 'SE', minFigures: 3)->items(20) as $h) {
    echo "{$h['rank']}. {$h['horse']['name']} {$h['rating']}\n";
}

$hr->stats->formGuide($raceId);     // every runner: form, last figure, driver strike rate, draw share
$hr->stats->raceSpeed($raceId);     // a speed figure per runner
$hr->stats->horseForm($horseId, starts: 10);
$hr->stats->horseKmCurve($horseId);
$hr->stats->headToHead($horseA, $horseB);
$hr->stats->drawBias($racecourseId, distance: 2140, start: 'autostart');
$hr->stats->startMethod($racecourseId);
$hr->stats->par($racecourseId);
$hr->stats->records($racecourseId);
$hr->stats->driver($driverId, season: 2026);    // strike rate, place rate, profit at final odds
$hr->stats->pairs(driver: $driverId);           // a driver for each trainer
$hr->stats->favourites(country: 'FR', season: 2026);
$hr->stats->oddsBands(country: 'SE');
$hr->stats->hotForm('trainer', country: 'NO');
$hr->stats->leaders('driver', by: 'prize', country: 'SE', season: 2026);
$hr->stats->trends('km_time', country: 'SE', from: 2016);
```

### Webhooks

Results pushed to your https address the moment they are final, each delivery signed.

```php
$hook = $hr->webhooks->create('https://example.com/hooks/racing', events: ['result.final', 'race.abandoned'], country: 'SE');
// keep $hook['secret']: it signs every delivery

$hr->webhooks->list();
$hr->webhooks->test($hook['id']);         // a real recent result, signed as usual
$hr->webhooks->deliveries($hook['id']);   // each delivery, its answer and tries
$hr->webhooks->delete($hook['id']);
```

On your side, check every delivery before you trust it:

```php
use HarnessRacing\Webhook\Signature;
use HarnessRacing\Exception\SignatureVerificationException;

try {
    $event = Signature::verify(file_get_contents('php://input'), $_SERVER['HTTP_X_SIGNATURE'] ?? '', $secret);
} catch (SignatureVerificationException) {
    http_response_code(400);
    exit;
}
// $event->type, $event->data
```

`X-Signature` is `t=<unix time>,v1=<HMAC-SHA256 of "<t>.<raw body>" with your secret>`. A delivery older than 5 minutes is refused as a possible replay; change the window with the fourth argument.

### The live stream

Results, abandoned races and price moves over one open connection (Server-Sent Events). The SDK reconnects by itself from the last event seen:

```php
use HarnessRacing\Webhook\Event;

$hr->stream->listen(function (Event $e) {
    echo "{$e->type}: ", json_encode($e->data), "\n";
    // return false to stop
}, events: ['result', 'odds'], country: ['SE', 'FR']);

// in a cron job instead: up to 50 at a time, carried on from the last cursor
$batch = $hr->stream->poll(events: 'result', cursor: $lastCursor);
$lastCursor = $batch->nextCursor();
```

## Every endpoint

All 68 endpoints of API v1. The full reference, with every field and a real example answer for each, is at **[harnessracingapi.com/documentation](https://harnessracingapi.com/documentation)**, and as [OpenAPI](https://harnessracingapi.com/openapi.json).

### Reference

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->reference->countries()` | `GET /v1/countries` | Free | Every country we hold, with the date its results start, how far back it is still being read, and what its results carry. |
| `$hr->reference->country('SE')` | `GET /v1/countries/{code}` | Free | One country in full, with its racecourses and how fresh its results are. |
| `$hr->reference->racecourses(country: 'FR')` | `GET /v1/racecourses` | Free | Every racecourse with results, by country. |
| `$hr->reference->racecourse($id)` | `GET /v1/racecourses/{id}` | Free | One racecourse, its circuit and how many races we hold there. |
| `$hr->account->usage()` | `GET /v1/usage` | Any | Your plan, calls today, your limits and when they reset. It never counts against your allowance. |
| `$hr->reference->status()` | `GET /v1/status` | Free | Whether results are arriving, country by country, and when each last landed. |
| `$hr->reference->coverage(country: 'NZ')` | `GET /v1/coverage` | Free | What we hold against what was raced, country by country and season by season since 2015: meetings and races expected and held, seasons with nothing held, results without every runner, and starters without a km time. Rebuilt nightly. Worst covered first. |

### Meetings and racecards

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->meetings->list(date: 'today', country: 'SE')` | `GET /v1/meetings` | Live | Race meetings by day and country, with their race counts and first start. |
| `$hr->meetings->get($id)` | `GET /v1/meetings/{id}` | Live | One meeting with every race on its card. |
| `$hr->racecards->list(date: 'tomorrow', country: 'FR')` | `GET /v1/racecards` | Live | Races coming up with every declared runner, driver, trainer and starting position. |
| `$hr->racecards->race($id)` | `GET /v1/races/{id}` | Live | One race, before or after the off, with every runner. |
| `$hr->racecards->runners($id)` | `GET /v1/races/{id}/runners` | Live | Just the runners of one race, in saddle cloth order before the off, finishing order after. |
| `$hr->days->get(date: 'today', country: 'SE')` | `GET /v1/days` | Live | Every meeting on a day with its full card: each race and every runner, with its form line, days since its last start and, before the off, the latest win price. The one call for a day, in place of meetings, racecards, results and horses one by one. |
| `$hr->changes->since($time, kind: 'scratching')` | `GET /v1/changes` | Live | Every race that changed since a time: new cards, scratchings, driver changes, off times, results in and results amended, oldest first. Ask from next_since each time instead of fetching whole days again. |

### Results

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->results->list(date: '2026-12-20', country: 'SE')` | `GET /v1/results` | Live | Every finished race on a day, with every runner, place, km time and odds. |
| `$hr->results->yesterday(country: 'SE')` | `GET /v1/results/yesterday` | Free | Every race from yesterday, at each racecourse's own day. The free key's home. |
| `$hr->results->latest(since: $time)` | `GET /v1/results/latest` | Live | Results that landed since a moment you give, newest first. Made for polling. |
| `$hr->results->get($raceId)` | `GET /v1/results/{race}` | Live | One finished race with every runner, its times and prize money. |

### Odds

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->odds->get($raceId)` | `GET /v1/odds/{race}` | Live | The win price of every runner: the latest read before the off, the final price once run, and how far it has moved. |
| `$hr->odds->history($raceId)` | `GET /v1/odds/{race}/history` | Live | Every win price we read for a race, runner by runner: every 5 minutes in its last hour, kept when it moves, then the final price. From 10 Nov 2026 for races priced by the Swedish, Nordic and French totes. |
| `$hr->odds->movers(country: 'SE')` | `GET /v1/odds/movers` | Live | Runners whose win price moved most in the last hour, across the races off in the next 3 hours, biggest first. |

### Pool games

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->games->list(type: 'V75')` | `GET /v1/games` | Free | The Swedish tote's pool games on a day (V75, V85, V86, V64, V65, GS75, V5, V4, V3): each leg's race and winning numbers, and the payouts for each number of correct legs. Payouts, turnover and winning systems are on the Analyst plan; on other plans they come back null with a note. |
| `$hr->games->get($id)` | `GET /v1/games/{id}` | Free | One pool game with its legs, winning numbers and payouts. |
| `$hr->games->form($id)` | `GET /v1/games/{id}/form` | Live | Every leg of one pool game with its runners in one call: each horse's form line and days off, its driver's last 30 days and trainer's season, the odds now, and how favourites do at that racecourse. On the Analyst plan also speed figures and each runner's share of the pool. |

### Archive

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->archive->results('2025-01-01', '2025-01-31')` | `GET /v1/archive/results` | Archive | Every result between two days, by country or racecourse, as far back as we hold. For a backtest over months or years, /v1/archive/days/{date} gives a whole day as one file, one call a day. |
| `$hr->archive->downloadDay('2025-06-01', 'csv.gz')` | `GET /v1/archive/days/{date}` | Archive | One day from every country in one download: CSV (a row per runner) or NDJSON (a race a line), each also gzipped. |
| `$hr->archive->meetings('2025-01-01', '2025-01-31')` | `GET /v1/archive/meetings` | Archive | Every meeting between two days, with its race count. |
| `$hr->archive->search('Pommeau', type: 'horse')` | `GET /v1/search` | Archive | Find horses, drivers, trainers and racecourses by name. |

### Horses

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->horses->list(country: 'SE', born: 2021)` | `GET /v1/horses` | Archive | Horses by country, sex or year of birth. |
| `$hr->horses->get($id)` | `GET /v1/horses/{id}` | Archive | A horse's profile with its record and best km time. |
| `$hr->horses->starts($id)` | `GET /v1/horses/{id}/starts` | Archive | Every start of a horse's career, newest first, with its place, driver and km time. |
| `$hr->horses->earnings($id)` | `GET /v1/horses/{id}/earnings` | Archive | Prize money year by year, with starts and wins. |

### Drivers and trainers

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->drivers->list(country: 'NO')` | `GET /v1/drivers` | Archive | Drivers by country, with their starts and wins. |
| `$hr->drivers->get($id)` | `GET /v1/drivers/{id}` | Archive | A driver's profile and record. |
| `$hr->drivers->starts($id, '2026-01-01', '2026-06-30')` | `GET /v1/drivers/{id}/starts` | Archive | Every runner a driver drove, newest first. |
| `$hr->trainers->list(country: 'FI')` | `GET /v1/trainers` | Archive | Trainers by country, with their runners and wins. |
| `$hr->trainers->get($id)` | `GET /v1/trainers/{id}` | Archive | A trainer's profile and record. |
| `$hr->trainers->starts($id, $from, $to)` | `GET /v1/trainers/{id}/starts` | Archive | Every runner a trainer sent out, newest first. |

### Webhooks

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->webhooks->list()` | `GET /v1/hooks` | Live | Your webhooks and their state. |
| `$hr->webhooks->create($url, ['result.final'])` | `POST /v1/hooks` | Live | Send results to your https address, for every country or the ones you choose. Up to 10. Each delivery is signed: X-Signature: t=<unix time>,v1=<HMAC-SHA256 of "t.body" with the secret>. |
| `$hr->webhooks->delete($id)` | `DELETE /v1/hooks/{id}` | Live | Stop sending to an address. |
| `$hr->webhooks->test($id)` | `POST /v1/hooks/{id}/test` | Live | Send a real recent result to your address now, signed as usual. |
| `$hr->stream->listen($fn) / poll()` | `GET /v1/stream` | Live | Results, abandoned races and price moves as they land: pushed over one open connection (Server-Sent Events, with Accept: text/event-stream), or up to 50 at a time as plain JSON. |
| `$hr->webhooks->deliveries($id)` | `GET /v1/hooks/{id}/deliveries` | Live | Each delivery to an address, with its answer and tries. |

### Statistics: horses

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->stats->horseForm($id)` | `GET /v1/stats/horses/{id}/form` | Analyst | The form line, a rolling km time and a consistency score over the last starts. |
| `$hr->stats->horseKmCurve($id)` | `GET /v1/stats/horses/{id}/km-curve` | Analyst | Km time start by start over the career, with the fitted trend. |
| `$hr->stats->horseDistances($id)` | `GET /v1/stats/horses/{id}/distances` | Analyst | Win and place rate and km time by distance band. |
| `$hr->stats->horseRacecourses($id)` | `GET /v1/stats/horses/{id}/racecourses` | Analyst | The same profile, racecourse by racecourse. |
| `$hr->stats->horseRest($id)` | `GET /v1/stats/horses/{id}/rest` | Analyst | How the horse runs by the days since its last start. |
| `$hr->ratings->horses(country: 'SE')` | `GET /v1/ratings/horses` | Analyst | One comparable rating for every horse still racing, built each night from its speed figures: the average of its best 3 of its last 6 in the last year. Highest first, by country, or for one horse. |

### Statistics: people

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->stats->driver($id, season: 2026)` | `GET /v1/stats/drivers/{id}` | Analyst | Strike rate, place rate and profit at final odds, for the season and the last 14 and 30 days. |
| `$hr->stats->driverRacecourses($id)` | `GET /v1/stats/drivers/{id}/racecourses` | Analyst | A driver's strike rate at each racecourse. |
| `$hr->stats->trainer($id)` | `GET /v1/stats/trainers/{id}` | Analyst | A trainer's strike rate, place rate and profit, for the season and the last 14 and 30 days. |
| `$hr->stats->pairs(country: 'SE')` | `GET /v1/stats/pairs` | Analyst | How a driver does for a trainer, or the best pairs in a country. |
| `$hr->stats->headToHead($a, $b)` | `GET /v1/stats/head-to-head` | Analyst | Every race two horses met in, and who finished in front. |

### Statistics: racecourses

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->stats->drawBias($course, distance: 2140, start: 'autostart')` | `GET /v1/stats/draw-bias` | Analyst | Win share by starting position at a racecourse, for a distance and a start method. |
| `$hr->stats->startMethod($course)` | `GET /v1/stats/start-method` | Analyst | Autostart against standing start: win shares, breaks and km times at a racecourse. |
| `$hr->stats->par($course)` | `GET /v1/stats/racecourses/{id}/par` | Analyst | The par winning km time by distance and month at a racecourse. |
| `$hr->stats->records($course)` | `GET /v1/stats/racecourses/{id}/records` | Analyst | The fastest winning km time at each distance and start, with the horse that set it. |
| `$hr->stats->breaks('driver', country: 'SE')` | `GET /v1/stats/breaks` | Analyst | How often runners break into a gallop or are disqualified, by horse, driver or racecourse. |

### Statistics: races

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->stats->raceSpeed($raceId)` | `GET /v1/stats/races/{id}/speed` | Analyst | A speed figure for every runner, set against the median winner at that racecourse, distance and start. |
| `$hr->stats->formGuide($raceId)` | `GET /v1/stats/races/{id}/form-guide` | Analyst | Every declared runner with its form line, last figure, driver strike rate and draw share, in one call. |

### Statistics: markets and trends

| SDK call | Endpoint | Plan | What it gives |
|---|---|---|---|
| `$hr->stats->favourites(country: 'FR')` | `GET /v1/stats/favourites` | Analyst | How often the favourite wins and what backing every favourite returned. |
| `$hr->stats->oddsBands(country: 'SE')` | `GET /v1/stats/odds-bands` | Analyst | Runners grouped by final odds: how often each band wins against what the odds said. |
| `$hr->stats->hotForm('driver')` | `GET /v1/stats/hot-form` | Analyst | Drivers, trainers and horses winning most over the last 14 days. |
| `$hr->stats->leaders('trainer', by: 'prize')` | `GET /v1/stats/leaders` | Analyst | Leaders by wins or prize money for a country and season. |
| `$hr->stats->ageSex()` | `GET /v1/stats/age-sex` | Analyst | Win rates and km times by age and sex. |
| `$hr->stats->trends('km_time', country: 'SE')` | `GET /v1/stats/trends` | Analyst | A measure year by year for a country: winning km time, field size, favourites or breaks. |

Anything else, or a parameter added after this release, is one call away:

```php
$hr->get('/v1/races/{id}', ['id' => 'hr_rc_7kq2wm9fx']);
$hr->request('GET', '/v1/results', ['date' => 'yesterday', 'country' => 'SE']);
```

## Pagination

Lists come a page at a time (at most 50 items; the race-day bundle 10 meetings) with `meta.next_cursor`. Let the SDK follow it:

```php
// every item of every page, fetched as you go
foreach ($hr->archive->results('2025-01-01', '2025-03-31', country: 'FR')->items() as $race) { /* ... */ }

// stop after 200
foreach ($hr->horses->list(country: 'SE')->items(200) as $horse) { /* ... */ }

// page by page
foreach ($hr->racecards->list(country: 'SE')->pages() as $page) {
    echo count($page), " races on this page\n";
}

// or by hand
$page = $hr->results->list(date: 'yesterday', limit: 50);
while ($page !== null) {
    // ...
    $page = $page->nextPage();
}
```

## Errors

Every error the API sends becomes its own exception, all under `HarnessRacing\Exception\HarnessRacingException`:

| Exception | When | Useful extras |
|---|---|---|
| `AuthenticationException` | 401: no key, or a key that is not valid | |
| `UpgradeRequiredException` | 403: the endpoint or day is on a bigger plan | `planNeeded()` |
| `NotFoundException` | 404: no race, horse or person with that id | |
| `ValidationException` | 400 or 422: a parameter missing, malformed or unknown | `allowed()` lists the parameters the endpoint takes |
| `RateLimitException` | 429: too many calls this minute (retried first) | `retryAfter()` |
| `QuotaExceededException` | 429: the day's calls are spent (never retried) | `planNeeded()` |
| `NotReadyException` | 503: a nightly figure is not built yet | |
| `ServerException` | 5xx (retried first) | |
| `ConnectionException` | no answer: DNS, TLS, timeout (retried first) | |
| `SignatureVerificationException` | a webhook delivery that does not check out | |

Every `ApiException` carries `$e->status`, `$e->errorCode`, `$e->getMessage()` (written for people, with the request id), `$e->docs()` and `$e->requestId`.

```php
use HarnessRacing\Exception\{UpgradeRequiredException, NotFoundException, ApiException};

try {
    $hr->stats->raceSpeed($raceId);
} catch (UpgradeRequiredException $e) {
    echo "Opens on the {$e->planNeeded()} plan\n";
} catch (NotFoundException) {
    echo "No such race\n";
} catch (ApiException $e) {
    error_log("{$e->errorCode}: {$e->getMessage()}");
}
```

## Retries, timeouts and rate limits

- A **minute's rate limit** (429 `rate_limited`) is retried after the `Retry-After` the API sends.
- **Server errors** and **dropped connections** are retried with exponential backoff and jitter, for calls that are safe to repeat (GET and DELETE). A POST is never sent twice.
- A **day's quota** (429 `quota_exceeded`), a bad request, a missing key or plan: never retried, thrown at once.
- Every answer reports your limits: `$response->rateLimit()` or `$hr->lastRateLimit()` gives `limit`, `remaining`, `resetsAt` and `quotaRemaining`. Your usage for the day: `$hr->account->usage()`, which never counts against it.

## Configuration

```php
$hr = new HarnessRacing\Client('your-key', [
    'timeout'          => 30.0,     // seconds per call
    'max_retries'      => 2,        // after the first try
    'retry_base_delay' => 0.5,      // seconds, doubled each retry
    'max_retry_delay'  => 30.0,     // the longest wait, Retry-After included
    'user_agent'       => 'my-app/2.1',   // put in front of the SDK's own
    'transport'        => new HarnessRacing\Http\CurlTransport([CURLOPT_PROXY => 'http://proxy:3128']),
]);
```

The key can also come from the environment: `HARNESS_RACING_API_KEY`. It is sent in the `X-API-Key` header, never in the address, so it stays out of logs.

## Laravel and Symfony

**Laravel**, in a service provider:

```php
$this->app->singleton(HarnessRacing\Client::class, fn () => new HarnessRacing\Client(config('services.harness_racing.key')));
```

Then type-hint `HarnessRacing\Client` in any controller, job or command. A scheduled job for the day's changes:

```php
Schedule::call(function (HarnessRacing\Client $hr) {
    $since = Cache::get('hr.since', now()->subMinutes(15)->toIso8601ZuluString());
    $page = $hr->changes->since($since, country: 'SE');
    foreach ($page->items() as $change) {
        RaceChanged::dispatch($change);
    }
    Cache::forever('hr.since', $page->meta['next_since']);
})->everyMinute();
```

**Symfony**, in `config/services.yaml`:

```yaml
HarnessRacing\Client:
    arguments: ['%env(HARNESS_RACING_API_KEY)%']
```

## Testing your own code

The client takes any `HarnessRacing\Http\Transport`, so your tests can answer from fixtures with no network:

```php
final class FixtureTransport implements HarnessRacing\Http\Transport
{
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HarnessRacing\Http\HttpResponse
    {
        return new HarnessRacing\Http\HttpResponse(200, ['x-request-id' => 'test'], file_get_contents(__DIR__ . '/fixtures/results.json'));
    }

    public function stream(string $method, string $url, array $headers, callable $onChunk, float $timeout): int
    {
        return 200;
    }
}

$hr = new HarnessRacing\Client('test', ['transport' => new FixtureTransport()]);
```

Every endpoint's real example answer is in the [OpenAPI document](https://harnessracingapi.com/openapi.json), ready to save as a fixture.

The SDK's own tests: `composer install && composer test`.

## AI assistants and MCP

The API is also an **MCP server** at `https://harnessracingapi.com/mcp`: add it to Claude, ChatGPT, Cursor or Claude Code with your key and ask about any race, horse or driver in plain words. The same plans apply. See [MCP tools](https://harnessracingapi.com/documentation/mcp-tools).

For coding assistants, the documentation is also published as [`llms.txt`](https://harnessracingapi.com/llms.txt) and an agent [`skill.md`](https://harnessracingapi.com/skill.md).

## FAQ

**Which countries and how far back?**
Nineteen countries, from Sweden and France to the United States, Australia and New Zealand. How far back depends on the country; [`$hr->reference->countries()`](#every-endpoint) gives each one's first day, and `$hr->reference->coverage()` what is held season by season since 2015, both free.

**How fresh are results?**
Results are read as each country publishes them, and `$hr->reference->status()` shows when each country last landed. For the fastest delivery use [webhooks](#webhooks) or the [live stream](#the-live-stream).

**Trotting and pacing?**
Both, and monté too: every race carries its `gait` and its `start` (autostart or standing).

**Are ids stable?**
Yes. A horse, driver, trainer or racecourse keeps one id across the countries and sources it appears in, and a race keeps its id from card to result.

**Can I use the data commercially?**
Yes, in your own apps, sites and models, and show the results to your users. Reselling or republishing the data itself is not allowed. The terms are at [harnessracingapi.com/terms](https://harnessracingapi.com/terms).

**Where do I get help?**
[support@developerdata.net](mailto:support@developerdata.net), or the support page at [harnessracingapi.com/support](https://harnessracingapi.com/support). Quote the request id (`$response->requestId()` or `$e->requestId`) and it is found in seconds.

## Contributing

Issues and pull requests are welcome. Run `composer test` before you send one; the suite needs no network and no key.

## Licence

The SDK is MIT licensed, see [LICENSE](LICENSE). The data the API serves is licensed under the [API's terms](https://harnessracingapi.com/terms).

---

<p align="center">
  Built and run by <a href="https://developerdata.net">Developer Data</a>.<br>
  <a href="https://harnessracingapi.com"><strong>Harness Racing API</strong></a>: the trotting and pacing data API for 19 countries.
</p>
