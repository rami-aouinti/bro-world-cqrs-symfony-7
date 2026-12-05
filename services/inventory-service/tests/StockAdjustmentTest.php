<?php
declare(strict_types=1);
namespace Tests;
use App\Inventory\Domain\Stock;
use App\Inventory\Domain\Exception\StockConflict;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
final class StockAdjustmentTest extends TestCase
{
    public function testReservedStockPreserved():void
    {
        $stock=Stock::open(Uuid::uuid4()->toString());
        $stock->receive(100);$stock->reserve(Uuid::uuid4()->toString(),25);
        $stock->adjustPhysical(80,Uuid::uuid4()->toString());
        self::assertSame(80,$stock->state()['on_hand']);self::assertSame(25,$stock->state()['reserved']);self::assertSame(55,$stock->state()['available']);
        $this->expectException(StockConflict::class);$stock->adjustPhysical(24,Uuid::uuid4()->toString());
    }
}
