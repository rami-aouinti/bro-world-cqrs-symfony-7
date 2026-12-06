<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cart\Infrastructure\CustomerPurchaseConsumer;
use PHPUnit\Framework\TestCase;

final class CustomerPurchaseSubtractionTest extends TestCase
{
    private const A = '00000000-0000-4000-8000-000000000001';
    private const B = '00000000-0000-4000-8000-000000000002';

    public function testPartialPurchasePreservesRemainingQuantityAndOtherProducts(): void
    {
        $current = [['id'=>self::A,'quantity'=>5],['id'=>self::B,'quantity'=>2]];
        self::assertSame(
            [['id'=>self::A,'quantity'=>3],['id'=>self::B,'quantity'=>2]],
            CustomerPurchaseConsumer::subtract($current,[['id'=>self::A,'quantity'=>2]])
        );
    }

    public function testFullyPurchasedLineIsRemoved(): void
    {
        self::assertSame(
            [['id'=>self::B,'quantity'=>2]],
            CustomerPurchaseConsumer::subtract(
                [['id'=>self::A,'quantity'=>1],['id'=>self::B,'quantity'=>2]],
                [['id'=>self::A,'quantity'=>1]]
            )
        );
    }

    public function testPurchaseLargerThanRemainingQuantityCannotCreateNegativeLines(): void
    {
        self::assertSame([], CustomerPurchaseConsumer::subtract(
            [['id'=>self::A,'quantity'=>1]], [['id'=>self::A,'quantity'=>3]]
        ));
    }

    public function testUnrelatedPurchaseLeavesCartUnchanged(): void
    {
        $current = [['id'=>self::A,'quantity'=>2]];
        self::assertSame($current, CustomerPurchaseConsumer::subtract($current,[['id'=>self::B,'quantity'=>1]]));
    }

    public function testEmptyCartRemainsEmpty(): void
    {
        self::assertSame([], CustomerPurchaseConsumer::subtract([],[['id'=>self::A,'quantity'=>1]]));
    }
}
