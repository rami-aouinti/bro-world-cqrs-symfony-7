<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\Commerce\CouponDiscount;
use PHPUnit\Framework\TestCase;

final class CouponDiscountTest extends TestCase
{
    public function testPercentRoundsDown(): void
    {
        self::assertSame(149, CouponDiscount::calculate(999, 'percent', 15));
    }
    public function testFixedCannotMakeOrderFree(): void
    {
        self::assertSame(99, CouponDiscount::calculate(100, 'fixed', 200));
    }
    public function testEmptyOrMinimalSubtotal(): void
    {
        self::assertSame(0, CouponDiscount::calculate(0, 'fixed', 100));
        self::assertSame(0, CouponDiscount::calculate(1, 'percent', 99));
    }
    public function testLargeSubtotalDoesNotOverflow(): void
    {
        $subtotal = PHP_INT_MAX;
        self::assertSame($subtotal - intdiv($subtotal, 100) - 1, CouponDiscount::calculate($subtotal, 'percent', 99));
    }
    public function testInvalidPercent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CouponDiscount::calculate(100, 'percent', 100);
    }
}
