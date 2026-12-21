<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Exception\ApiException;
use HarnessRacing\Http\HttpResponse;
use HarnessRacing\Response;
use HarnessRacing\Webhook\Event;

/**
 * GET /v1/stream: results, abandoned races and price moves as they land. Live plan and up.
 *
 * Two ways in: {@see listen()} holds one connection open (Server-Sent Events) and calls you per event, reconnecting by
 * itself from the last event seen; {@see poll()} asks for up to 50 at a time as plain JSON, for a cron job.
 */
final class Stream extends Resource
{
    public const EVENTS = ['result', 'odds', 'abandoned'];

    /**
     * Listens for events and calls $onEvent with each one. Return false from $onEvent to stop.
     *
     * @param callable(Event): (bool|void)    $onEvent
     * @param string|list<string>|null        $events  result, odds, abandoned (all three when left out)
     * @param string|list<string>|null        $country
     * @param string|\DateTimeInterface|null  $since   start up to an hour back instead of now
     * @param float|null                      $for     stop after this many seconds; null listens until $onEvent returns false
     * @param int                             $maxReconnects give up after this many reconnects in a row with no event between
     */
    public function listen(callable $onEvent, string|array|null $events = null, string|array|null $country = null, string|\DateTimeInterface|null $since = null, ?float $for = null, int $maxReconnects = 10): void
    {
        $end = $for === null ? null : microtime(true) + $for;
        $lastId = null;
        $failures = 0;
        $stop = false;
        while (!$stop) {
            $left = $end === null ? 3600.0 : $end - microtime(true);
            if ($left <= 0) {
                return;
            }
            $buffer = '';
            $got = false;
            $headers = $lastId !== null ? ['Last-Event-ID' => $lastId] : [];
            $params = ['events' => $events, 'country' => $country, 'since' => $lastId === null ? $since : null];
            $body = '';
            $status = $this->client->openStream('/v1/stream', $params, $headers, function (string $chunk) use (&$buffer, &$lastId, &$got, &$stop, &$body, $onEvent, $end): bool {
                if (strlen($body) < 4096) {
                    $body .= $chunk;                                // kept to read an error answer
                }
                $buffer .= str_replace("\r\n", "\n", $chunk);
                while (($p = strpos($buffer, "\n\n")) !== false) {
                    $block = substr($buffer, 0, $p);
                    $buffer = substr($buffer, $p + 2);
                    $ev = Event::fromSse($block);
                    if ($ev === null) {
                        continue;
                    }
                    $got = true;
                    if ($ev->id !== null) {
                        $lastId = $ev->id;
                    }
                    if ($ev->isHeartbeat()) {
                        continue;                                   // a ping: it only moves the position on
                    }
                    if ($ev->type === 'reconnect') {
                        return false;                               // the server asks for a fresh connection: carry on from $lastId
                    }
                    if ($onEvent($ev) === false) {
                        $stop = true;
                        return false;
                    }
                }
                return $end === null || microtime(true) < $end;
            }, $left);
            if ($stop || ($end !== null && microtime(true) >= $end)) {
                return;
            }
            if ($status >= 400) {
                throw ApiException::fromResponse(new HttpResponse($status, [], $body));
            }
            $failures = $got ? 0 : $failures + 1;
            if ($failures > $maxReconnects) {
                throw new \HarnessRacing\Exception\ConnectionException("The stream closed $failures times in a row without an event.");
            }
            usleep((int) (min(30, 2 ** min($failures, 5)) * 1e5));   // 0.1 s, then backing off to 3 s
        }
    }

    /**
     * Up to 50 events as plain JSON. Pass the last answer's meta.next_cursor to carry on; without it, the last 15 minutes.
     *
     * @param string|list<string>|null $events
     * @param string|list<string>|null $country
     */
    public function poll(string|array|null $events = null, string|array|null $country = null, ?string $cursor = null): Response
    {
        return $this->call('/v1/stream', compact('events', 'country', 'cursor'));
    }
}
