<?php

declare(strict_types=1);

namespace HarnessRacing\Webhook;

use HarnessRacing\Exception\SignatureVerificationException;

/**
 * Checks a webhook delivery. Every delivery carries
 *
 *     X-Signature: t=<unix time>,v1=<HMAC-SHA256 of "<t>.<raw body>" with your webhook's secret>
 *
 * so a delivery that was not sent by the API, was changed on the way, or is being replayed later, is refused.
 */
final class Signature
{
    public const HEADER = 'X-Signature';

    /**
     * Verifies the delivery and returns it as an {@see Event}.
     *
     * @param string $payload   the raw request body, exactly as received (file_get_contents('php://input'))
     * @param string $header    the X-Signature header
     * @param string $secret    the secret given when the webhook was made
     * @param int    $tolerance seconds a delivery stays valid; 0 skips the time check
     *
     * @throws SignatureVerificationException
     */
    public static function verify(string $payload, string $header, string $secret, int $tolerance = 300, ?int $now = null): Event
    {
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't' && ctype_digit($v)) {
                $t = (int) $v;
            } elseif ($k === 'v1' && $v !== '') {
                $sigs[] = strtolower($v);
            }
        }
        if ($t === null || $sigs === []) {
            throw new SignatureVerificationException('The X-Signature header is missing its t= or v1= part.');
        }
        $expected = self::sign($payload, $secret, $t);
        $match = false;
        foreach ($sigs as $s) {
            $match = $match || hash_equals($expected, $s);
        }
        if (!$match) {
            throw new SignatureVerificationException('The signature does not match this body and secret.');
        }
        if ($tolerance > 0 && abs(($now ?? time()) - $t) > $tolerance) {
            throw new SignatureVerificationException('The delivery is older than ' . $tolerance . ' seconds: refused as a possible replay.');
        }
        return Event::fromWebhook($payload);
    }

    /** True or false instead of an exception. */
    public static function isValid(string $payload, string $header, string $secret, int $tolerance = 300): bool
    {
        try {
            self::verify($payload, $header, $secret, $tolerance);
            return true;
        } catch (SignatureVerificationException) {
            return false;
        }
    }

    /** The v1 signature of a body at a time: for tests of your own endpoint. */
    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    }

    /** A whole X-Signature header for a body: for tests of your own endpoint. */
    public static function header(string $payload, string $secret, ?int $timestamp = null): string
    {
        $t = $timestamp ?? time();
        return 't=' . $t . ',v1=' . self::sign($payload, $secret, $t);
    }
}
