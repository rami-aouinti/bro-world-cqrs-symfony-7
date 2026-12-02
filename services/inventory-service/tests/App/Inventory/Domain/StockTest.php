<?php
declare(strict_types=1);
namespace Tests\App\Inventory\Domain;
use App\Inventory\Domain\Stock;
use App\Inventory\Domain\Exception\StockConflict;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
final class StockTest extends TestCase
{
    public function testReserveConfirmAndReplay(): void
    {
        $s=Stock::open(Uuid::uuid4()->toString()); $r=Uuid::uuid4()->toString();
        $s->receive(10); $s->reserve($r,3); $s->reserve($r,3);
        self::assertSame(7,$s->state()['available']);
        $s->confirm($r); $s->confirm($r);
        self::assertSame(7,$s->state()['on_hand']); self::assertSame(0,$s->state()['reserved']);
        $replay=new Stock(); $replay->initializeState($s->getUncommittedEvents());
        self::assertSame($s->state(),$replay->state());
    }
    public function testRelease(): void
    {
        $s=Stock::open(Uuid::uuid4()->toString()); $r=Uuid::uuid4()->toString();
        $s->receive(10); $s->reserve($r,3); $s->release($r);
        self::assertSame(10,$s->state()['available']);
    }
    public function testCompensatingConfirmedAndReservedLinesIsIdempotent(): void
    {
        $stock = Stock::open(Uuid::uuid4()->toString());
        $confirmed = Uuid::uuid4()->toString();
        $reserved = Uuid::uuid4()->toString();
        $stock->receive(10);
        $stock->reserve($confirmed, 3);
        $stock->reserve($reserved, 2);
        $stock->confirm($confirmed);
        $stock->reverse($confirmed);
        $stock->reverse($reserved);
        $stock->reverse($confirmed);
        $stock->reverse($reserved);

        self::assertSame(10, $stock->state()['on_hand']);
        self::assertSame(0, $stock->state()['reserved']);
        $replay = new Stock();
        $replay->initializeState($stock->getUncommittedEvents());
        self::assertSame($stock->state(), $replay->state());
    }

    public function testOversellRejected(): void
    {
        $s=Stock::open(Uuid::uuid4()->toString()); $s->receive(2);
        $this->expectException(StockConflict::class); $s->reserve(Uuid::uuid4()->toString(),3);
    }
    public function testClosedStockRejectsNewReservations(): void
    {
        $s=Stock::open(Uuid::uuid4()->toString()); $s->receive(2); $s->close();
        $this->expectException(StockConflict::class); $s->reserve(Uuid::uuid4()->toString(),1);
    }
}
