<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsCallback;
use App\Notification\Domain\SmsSegmentOutcome;
use PHPUnit\Framework\TestCase;

final class SmsCallbackTest extends TestCase
{
    public function testValidTerminalCallback(): void
    {
        $callback = new SmsCallback('twilio', 'SM123', SmsSegmentOutcome::Delivered);
        self::assertSame('SM123', $callback->reference);
    }

    public function testUnknownProviderRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SmsCallback('unknown', 'SM123', SmsSegmentOutcome::Delivered);
    }

    public function testNonTerminalCallbackRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SmsCallback('vonage', 'abc', SmsSegmentOutcome::Accepted);
    }

    public function testUnsafeReferenceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SmsCallback('twilio', 'invalid reference', SmsSegmentOutcome::Delivered);
    }
}
