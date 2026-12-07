<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsSegmentOutcome;
use App\Notification\Infrastructure\SmsCallbackNormalizer;
use PHPUnit\Framework\TestCase;

final class SmsCallbackNormalizerTest extends TestCase
{
    public function testTwilioDelivered(): void
    {
        $callback = (new SmsCallbackNormalizer())->twilio(['MessageSid'=>'SM123','MessageStatus'=>'delivered']);
        self::assertNotNull($callback);
        self::assertSame('twilio', $callback->provider);
        self::assertSame(SmsSegmentOutcome::Delivered, $callback->outcome);
    }

    public function testVonageFailure(): void
    {
        $callback = (new SmsCallbackNormalizer())->vonage(['messageId'=>'abc','status'=>'expired']);
        self::assertNotNull($callback);
        self::assertSame(SmsSegmentOutcome::Undeliverable, $callback->outcome);
    }

    public function testNonTerminalAndUnknownStatusesAreIgnored(): void
    {
        $normalizer = new SmsCallbackNormalizer();
        self::assertNull($normalizer->twilio(['MessageStatus'=>'sent']));
        self::assertNull($normalizer->vonage(['status'=>'unknown']));
    }

    public function testTerminalEventWithoutReferenceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new SmsCallbackNormalizer())->twilio(['MessageStatus'=>'delivered']);
    }
}
