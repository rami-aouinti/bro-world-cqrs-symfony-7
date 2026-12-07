<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\TwilioWebhookVerifier;
use App\Notification\Infrastructure\VonageWebhookVerifier;
use PHPUnit\Framework\TestCase;

final class SmsWebhookVerifierTest extends TestCase
{
    public function testTwilioExactUrlAndTampering(): void
    {
        $url = 'https://example.test/callback';
        $form = ['MessageStatus'=>'delivered','MessageSid'=>'SM123'];
        $signature = base64_encode(hash_hmac('sha1', $url.'MessageSidSM123MessageStatusdelivered', 'test-token', true));
        $verifier = new TwilioWebhookVerifier('test-token', $url);
        self::assertTrue($verifier->valid($url, $form, $signature));
        self::assertFalse($verifier->valid($url.'/other', $form, $signature));
        self::assertFalse($verifier->valid($url, array_replace($form, ['MessageStatus'=>'failed']), $signature));
        self::assertFalse((new TwilioWebhookVerifier('', $url))->valid($url, $form, $signature));
    }

    public function testVonageTimestampAndSignature(): void
    {
        $params = ['timestamp'=>'1800000000','status'=>'delivered','messageId'=>'abc'];
        $params['sig'] = hash_hmac('sha256', '&messageId=abc&status=delivered&timestamp=1800000000', 'test-secret');
        $verifier = new VonageWebhookVerifier('test-secret');
        self::assertTrue($verifier->valid($params, 1800000000));
        self::assertFalse($verifier->valid($params, 1800000301));
        self::assertFalse($verifier->valid(array_replace($params, ['status'=>'failed']), 1800000000));
        self::assertFalse((new VonageWebhookVerifier(''))->valid($params, 1800000000));
    }
}
