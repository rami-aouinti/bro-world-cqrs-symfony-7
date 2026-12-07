<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\NotificationStatus;
use App\Notification\Domain\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class RetryPolicyTest extends TestCase
{
    public function testRetryScheduleAndJitter(): void
    {
        foreach ([1 => 10, 2 => 20, 3 => 40, 4 => 80] as $attempt => $base) {
            self::assertSame($base, RetryPolicy::delaySeconds($attempt, 0));
            self::assertSame($base + intdiv($base, 5), RetryPolicy::delaySeconds($attempt, intdiv($base, 5)));
        }
        self::assertSame(300, RetryPolicy::delaySeconds(PHP_INT_MAX, 60));
    }

    public function testTerminalOutcomes(): void
    {
        self::assertSame(NotificationStatus::Queued, RetryPolicy::outcome(4, false));
        self::assertSame(NotificationStatus::Failed, RetryPolicy::outcome(5, false));
        self::assertSame(NotificationStatus::Sent, RetryPolicy::outcome(5, true));
        self::assertSame(NotificationStatus::Failed, RetryPolicy::outcome(1, false, true));
        self::assertTrue(NotificationStatus::Failed->isTerminal());
        self::assertFalse(NotificationStatus::Queued->isTerminal());
    }

    public function testInvalidAttempt(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RetryPolicy::delaySeconds(0);
    }

    public function testInvalidJitter(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RetryPolicy::delaySeconds(1, 3);
    }
}
