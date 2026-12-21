<?php
// Results and price moves pushed over one open connection (Server-Sent Events). Reconnects by itself.

require __DIR__ . '/../vendor/autoload.php';

use HarnessRacing\Webhook\Event;

$hr = new HarnessRacing\Client();

$hr->stream->listen(function (Event $e): void {
    match ($e->type) {
        'result' => print("RESULT {$e->data['race']} at {$e->data['result_at']}: {$e->data['url']}\n"),
        'odds' => print("PRICE  {$e->data['race']} #{$e->data['number']} now {$e->data['win']}\n"),
        'abandoned' => print("ABANDONED {$e->data['race']}\n"),
        default => null,
    };
}, events: ['result', 'odds', 'abandoned'], country: ['SE', 'FR']);
