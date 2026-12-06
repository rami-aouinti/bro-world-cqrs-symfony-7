<?php

declare(strict_types=1);

namespace Tests;

use App\Returns\Domain\RefundCalculator;
use PHPUnit\Framework\TestCase;

final class RefundCalculatorTest extends TestCase
{
    public function testFullReturnMatchesCapturedAmountAndIgnoresInputOrder(): void
    {
        $calculator = new RefundCalculator();
        $lines = ['b' => ['unit_cents' => 101, 'quantity' => 2], 'a' => ['unit_cents' => 100, 'quantity' => 1]];
        $expected = ['cents' => 277, 'lines' => ['a' => 91, 'b' => 186]];

        self::assertSame($expected, $calculator->quote($lines, 277, ['b' => 2, 'a' => 1]));
        self::assertSame($expected, $calculator->quote(array_reverse($lines, true), 277, ['a' => 1, 'b' => 2]));
    }

    public function testSeparatePartialRefundsAllocateEveryCentOnce(): void
    {
        $calculator = new RefundCalculator();
        $lines = ['a' => ['unit_cents' => 100, 'quantity' => 3]];
        $first = $calculator->quote($lines, 298, ['a' => 1]);
        $rest = $calculator->quote($lines, 298, ['a' => 2], ['a' => 1]);

        self::assertSame(100, $first['cents']);
        self::assertSame(198, $rest['cents']);
    }

    public function testRejectsQuantityAlreadyAllocatedToEarlierRefund(): void
    {
        $this->expectException(\DomainException::class);
        (new RefundCalculator())->quote(['a' => ['unit_cents' => 100, 'quantity' => 2]], 200, ['a' => 2], ['a' => 1]);
    }

    public function testZeroCaptureCanBeQuoted(): void
    {
        self::assertSame(
            ['cents' => 0, 'lines' => ['a' => 0]],
            (new RefundCalculator())->quote(['a' => ['unit_cents' => 100, 'quantity' => 1]], 0, ['a' => 1]),
        );
    }

    public function testRejectsCaptureHigherThanLinePrices(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RefundCalculator())->quote(['a' => ['unit_cents' => 100, 'quantity' => 1]], 101, ['a' => 1]);
    }
    public function testDiscountedOrderRefundNeverExceedsCapturedTotal(): void
    {
        $calculator = new \App\Returns\Domain\RefundCalculator();
        $purchased = ['a'=>['unit_cents'=>700,'quantity'=>2], 'b'=>['unit_cents'=>1000,'quantity'=>1]];
        $first = $calculator->quote($purchased, 2101, ['a'=>1]);
        $second = $calculator->quote($purchased, 2101, ['a'=>1,'b'=>1], ['a'=>1]);
        self::assertSame(2101, $first['cents'] + $second['cents']);
    }
}
