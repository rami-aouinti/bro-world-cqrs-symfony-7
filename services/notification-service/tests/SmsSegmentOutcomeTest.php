<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsAttemptStatus;
use App\Notification\Domain\SmsSegmentOutcome as Segment;
use PHPUnit\Framework\TestCase;

final class SmsSegmentOutcomeTest extends TestCase
{
    public function testPendingSegmentPreventsTerminalStatus(): void
    {
        self::assertSame(SmsAttemptStatus::Accepted, Segment::aggregate([Segment::Delivered, Segment::Accepted]));
        self::assertSame(SmsAttemptStatus::Accepted, Segment::aggregate([Segment::Undeliverable, Segment::Accepted]));
    }

    public function testAllDelivered(): void
    {
        self::assertSame(SmsAttemptStatus::Delivered, Segment::aggregate([Segment::Delivered, Segment::Delivered]));
    }

    public function testFailedSegmentPreventsCompleteDelivery(): void
    {
        self::assertSame(SmsAttemptStatus::Undeliverable, Segment::aggregate([Segment::Delivered, Segment::Undeliverable]));
    }

    public function testEmptySetRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Segment::aggregate([]);
    }
}
