<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsQuotaLimits;
use PHPUnit\Framework\TestCase;

final class SmsQuotaLimitsTest extends TestCase
{
    public function testExactBudgetBoundary(): void
    {
        $limits = new SmsQuotaLimits(2, 10, 100, 1000);
        self::assertTrue($limits->permits(1, 90, 10, false));
        self::assertFalse($limits->permits(1, 90, 11, false));
        self::assertFalse($limits->permits(2, 0, 1, false));
        self::assertTrue($limits->permits(2, 100, 1, true));
    }

    public function testZeroLimitsAndInvalidCostsDeny(): void
    {
        self::assertFalse((new SmsQuotaLimits(0, 0, 0, 0))->permits(0, 0, 1, false));
        self::assertFalse((new SmsQuotaLimits(1, 1, 100, 100))->permits(0, 0, 0, false));
    }

    public function testNegativeLimitRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SmsQuotaLimits(-1, 1, 100, 100);
    }
}
