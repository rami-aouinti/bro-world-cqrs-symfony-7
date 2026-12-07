<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsSegmentOutcome;
use App\Notification\Infrastructure\AuthenticatedSmsCallbacks;
use App\Notification\Infrastructure\SmsCallbackNormalizer;
use App\Notification\Infrastructure\StrictSmsFormParser;
use App\Notification\Infrastructure\TwilioWebhookVerifier;
use App\Notification\Infrastructure\VonageWebhookVerifier;
use PHPUnit\Framework\TestCase;

final class AuthenticatedSmsCallbacksTest extends TestCase
{
    private const URL = 'https://example.test/callback';
    private const ACCOUNT = 'ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private function gateway(): AuthenticatedSmsCallbacks
    {
        return new AuthenticatedSmsCallbacks(new StrictSmsFormParser(), new TwilioWebhookVerifier('test-token', self::URL), new VonageWebhookVerifier('test-secret'), new SmsCallbackNormalizer(), self::ACCOUNT, 'test-key');
    }

    private function twilioSignature(string $account): string
    {
        return base64_encode(hash_hmac('sha1', self::URL.'AccountSid'.$account.'MessageSidSM123MessageStatusdelivered', 'test-token', true));
    }

    public function testTwilioVerifiedAccount(): void
    {
        $body = 'AccountSid='.self::ACCOUNT.'&MessageSid=SM123&MessageStatus=delivered';
        $callback = $this->gateway()->twilio(self::URL, $body, $this->twilioSignature(self::ACCOUNT));
        self::assertNotNull($callback);
        self::assertSame(SmsSegmentOutcome::Delivered, $callback->outcome);
    }

    public function testSignedWrongAccountRejected(): void
    {
        $account = 'AC'.str_repeat('b', 32);
        $body = 'AccountSid='.$account.'&MessageSid=SM123&MessageStatus=delivered';
        $this->expectException(\DomainException::class);
        $this->gateway()->twilio(self::URL, $body, $this->twilioSignature($account));
    }

    public function testTamperedTwilioStatusRejected(): void
    {
        $body = 'AccountSid='.self::ACCOUNT.'&MessageSid=SM123&MessageStatus=failed';
        $this->expectException(\DomainException::class);
        $this->gateway()->twilio(self::URL, $body, $this->twilioSignature(self::ACCOUNT));
    }

    public function testVonageVerifiedAccount(): void
    {
        $body = 'api-key=test-key&messageId=abc&status=delivered&timestamp=1800000000';
        $sig = hash_hmac('sha256', '&api-key=test-key&messageId=abc&status=delivered&timestamp=1800000000', 'test-secret');
        $callback = $this->gateway()->vonage($body.'&sig='.$sig, 1800000000);
        self::assertNotNull($callback);
        self::assertSame('abc', $callback->reference);
    }

    public function testExpiredVonageCallbackRejected(): void
    {
        $body = 'api-key=test-key&messageId=abc&status=delivered&timestamp=1800000000';
        $sig = hash_hmac('sha256', '&api-key=test-key&messageId=abc&status=delivered&timestamp=1800000000', 'test-secret');
        $this->expectException(\DomainException::class);
        $this->gateway()->vonage($body.'&sig='.$sig, 1800000301);
    }
}
