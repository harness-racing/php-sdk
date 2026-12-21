<?php
// Your endpoint for webhook deliveries. Make the webhook once:
//   $hook = $hr->webhooks->create('https://example.com/hooks/racing', ['result.final'], 'SE');
//   keep $hook['secret'] (here read from HARNESS_RACING_WEBHOOK_SECRET)

require __DIR__ . '/../vendor/autoload.php';

use HarnessRacing\Exception\SignatureVerificationException;
use HarnessRacing\Webhook\Signature;

$payload = (string) file_get_contents('php://input');
$header = $_SERVER['HTTP_X_SIGNATURE'] ?? '';

try {
    $event = Signature::verify($payload, $header, (string) getenv('HARNESS_RACING_WEBHOOK_SECRET'));
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}

// answer fast, work after: a delivery that waits too long is tried again
http_response_code(204);
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();

error_log("harness racing webhook: {$event->type} " . json_encode($event->data));
