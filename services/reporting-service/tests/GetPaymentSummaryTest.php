<?php

declare(strict_types=1);

namespace Tests;

use App\Reporting\Application\Payments\GetPaymentSummary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GetPaymentSummaryTest extends TestCase
{
    public function testAcceptsLeapYear(): void
    {
        $query = new GetPaymentSummary('2024-01-01', '2025-01-01');

        self::assertSame('2024-01-01', $query->from);
        self::assertSame('2025-01-01', $query->to);
    }

    #[DataProvider('invalidRanges')]
    public function testRejectsInvalidRange(string $from, string $to): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new GetPaymentSummary($from, $to);
    }

    public static function invalidRanges(): iterable
    {
        yield 'invalid day' => ['2026-02-30', '2026-03-01'];
        yield 'empty range' => ['2026-12-01', '2026-12-01'];
        yield 'reversed range' => ['2026-12-02', '2026-12-01'];
        yield 'too wide' => ['2026-01-01', '2027-01-03'];
        yield 'null byte' => ["2026-12-01\0", '2026-12-02'];
    }
}
