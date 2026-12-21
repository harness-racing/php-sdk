<?php

declare(strict_types=1);

namespace HarnessRacing\Tests;

use HarnessRacing\Exception\SignatureVerificationException;
use HarnessRacing\Webhook\Signature;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';
    private const BODY = '{"event":"result.final","id":"ev_1","data":{"race":"hr_rc_1"}}';

    public function testAGoodDeliveryVerifies(): void
    {
        $t = 1_766_300_000;
        $ev = Signature::verify(self::BODY, Signature::header(self::BODY, self::SECRET, $t), self::SECRET, 300, $t + 10);
        self::assertSame('result.final', $ev->type);
        self::assertSame('hr_rc_1', $ev->data['data']['race']);
    }

    public function testTheSignatureMatchesTheDocumentedRecipe(): void
    {
        self::assertSame(hash_hmac('sha256', '100.' . self::BODY, self::SECRET), Signature::sign(self::BODY, self::SECRET, 100));
    }

    public function testAChangedBodyIsRefused(): void
    {
        $h = Signature::header(self::BODY, self::SECRET);
        $this->expectException(SignatureVerificationException::class);
        Signature::verify(str_replace('hr_rc_1', 'hr_rc_2', self::BODY), $h, self::SECRET);
    }

    public function testAnOldDeliveryIsRefused(): void
    {
        $h = Signature::header(self::BODY, self::SECRET, 1000);
        $this->expectException(SignatureVerificationException::class);
        Signature::verify(self::BODY, $h, self::SECRET, 300, 5000);
    }

    public function testAMalformedHeaderIsRefused(): void
    {
        self::assertFalse(Signature::isValid(self::BODY, 'nonsense', self::SECRET));
    }
}
