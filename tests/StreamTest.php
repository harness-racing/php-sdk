<?php

declare(strict_types=1);

namespace HarnessRacing\Tests;

use HarnessRacing\Client;
use HarnessRacing\Webhook\Event;
use PHPUnit\Framework\TestCase;

final class StreamTest extends TestCase
{
    public function testEventsAreParsedAcrossChunksAndPingsSkipped(): void
    {
        $t = new FakeTransport();
        $hr = new Client('k', ['transport' => $t]);
        $t->streamChunks = [
            "id: 1\n: ping 2026-12-21T18:00:00Z\n\n",
            "id: 2\nevent: result\ndata: {\"race\":\"hr_",
            "rc_1\"}\n\nid: 3\nevent: odds\ndata: {\"race\":\"hr_rc_2\"}\n\n",
        ];
        $seen = [];
        $hr->stream->listen(function (Event $e) use (&$seen) {
            $seen[] = [$e->id, $e->type, $e->data['race'] ?? null];
            return count($seen) < 2;
        }, events: ['result', 'odds'], country: 'SE');
        self::assertSame([['2', 'result', 'hr_rc_1'], ['3', 'odds', 'hr_rc_2']], $seen);
        self::assertSame('text/event-stream', $t->requests[0]['headers']['Accept']);
        self::assertSame(['events' => 'result,odds', 'country' => 'SE'], $t->query());
    }

    public function testAReconnectCarriesOnFromTheLastId(): void
    {
        $t = new FakeTransport();
        $hr = new Client('k', ['transport' => $t]);
        $t->streamChunks = ["id: 7\nevent: result\ndata: {}\n\nid: 8\nevent: reconnect\ndata: {\"after_ms\":1000}\n\n"];
        $n = 0;
        $hr->stream->listen(function (Event $e) use (&$n, $t) {
            $n++;
            if ($n === 1) {
                $t->streamChunks = ["id: 9\nevent: result\ndata: {}\n\n"];
                return true;
            }
            return false;
        });
        self::assertSame(2, $n);
        self::assertSame('8', $t->requests[1]['headers']['Last-Event-ID']);
    }
}
