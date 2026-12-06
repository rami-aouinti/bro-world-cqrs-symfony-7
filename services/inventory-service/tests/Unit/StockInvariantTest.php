<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Inventory\Domain\Exception\StockConflict;
use App\Inventory\Domain\Stock;
use PHPUnit\Framework\TestCase;

final class StockInvariantTest extends TestCase
{
    private const PRODUCT = '9c055b26-41b8-4c79-8fd5-b45237bef301';
    private const FIRST = '9c055b26-41b8-4c79-8fd5-b45237bef302';
    private const SECOND = '9c055b26-41b8-4c79-8fd5-b45237bef303';

    public function testRepeatedReservationDoesNotConsumeMoreStock(): void
    {
        $stock = Stock::open(self::PRODUCT);
        $stock->receive(10);
        $stock->reserve(self::FIRST, 6);
        $version = $stock->getPlayhead();
        $stock->reserve(self::FIRST, 6);
        self::assertSame($version, $stock->getPlayhead());
        self::assertSame(4, $stock->state()['available']);
        self::assertSame(6, $stock->state()['reserved']);
    }

    public function testReservationCannotExceedAvailableStock(): void
    {
        $stock = Stock::open(self::PRODUCT);
        $stock->receive(10);
        $stock->reserve(self::FIRST, 6);
        $this->expectException(StockConflict::class);
        $stock->reserve(self::SECOND, 5);
    }

    public function testRepeatedConfirmationIsIdempotent(): void
    {
        $stock = Stock::open(self::PRODUCT);
        $stock->receive(10);
        $stock->reserve(self::FIRST, 6);
        $stock->confirm(self::FIRST);
        $version = $stock->getPlayhead();
        $stock->confirm(self::FIRST);
        self::assertSame($version, $stock->getPlayhead());
        self::assertSame(4, $stock->state()['on_hand']);
        self::assertSame(0, $stock->state()['reserved']);
    }

    public function testRepeatedReleaseIsIdempotent(): void
    {
        $stock = Stock::open(self::PRODUCT);
        $stock->receive(10);
        $stock->reserve(self::FIRST, 6);
        $stock->release(self::FIRST);
        $version = $stock->getPlayhead();
        $stock->release(self::FIRST);
        self::assertSame($version, $stock->getPlayhead());
        self::assertSame(10, $stock->state()['available']);
    }

    public function testExternalAdjustmentCannotInvalidateReservation(): void
    {
        $stock = Stock::open(self::PRODUCT);
        $stock->receive(10);
        $stock->reserve(self::FIRST, 6);
        $this->expectException(StockConflict::class);
        $stock->adjustPhysical(5, self::SECOND);
    }
}
