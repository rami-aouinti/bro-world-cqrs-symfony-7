<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Inventory\Domain\Event\{StockOpened,StockReceived,StockReserved,StockReleased,StockConfirmed,StockClosed,StockAdjusted};
use Broadway\Domain\DomainMessage;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'inventory_events')]
final class InventoryProjection
{
    public function __construct(private readonly Connection $connection) {}
    public function __invoke(DomainMessage $message): void
    {
        $e=$message->getPayload(); $v=$message->getPlayhead();
        if (!$e instanceof StockOpened && !$e instanceof StockReceived && !$e instanceof StockReserved && !$e instanceof StockReleased && !$e instanceof StockConfirmed && !$e instanceof StockClosed && !$e instanceof StockAdjusted) { return; }
        $this->connection->transactional(function () use ($e,$v): void {
            try { $this->connection->insert('inventory_inbox',['aggregate_id'=>$e->id,'playhead'=>$v]); }
            catch (UniqueConstraintViolationException) { return; }
            if ($e instanceof StockOpened) {
                $this->connection->insert('inventory_stock',['id'=>$e->id,'product_id'=>$e->productId,'on_hand'=>0,'reserved'=>0,'closed'=>0,'version'=>$v]);
                $this->appendAvailability($e->id);
                return;
            }
            $changes=match(true) {
                $e instanceof StockAdjusted=>[$e->delta,0],
                $e instanceof StockReceived=>[$e->quantity,0],
                $e instanceof StockReserved=>[0,$e->quantity],
                $e instanceof StockReleased=>[0,-$e->quantity],
                $e instanceof StockConfirmed=>[-$e->quantity,-$e->quantity],
                default=>[0,0]
            };
            $affected=$this->connection->executeStatement('UPDATE inventory_stock SET on_hand=on_hand+?, reserved=reserved+?, closed=GREATEST(closed,?), version=? WHERE id=? AND version=?',[$changes[0],$changes[1],$e instanceof StockClosed?1:0,$v,$e->id,$v-1]);
            if ($affected!==1) { throw new \RuntimeException('Inventory projection gap.'); }
            $this->appendAvailability($e->id);
        });
    }

    private function appendAvailability(string $id): void
    {
        $row=$this->connection->fetchAssociative('SELECT product_id,version,on_hand-reserved AS available,closed FROM inventory_stock WHERE id=?',[$id]);
        if ($row===false) throw new \RuntimeException('Missing inventory projection');
        $this->connection->insert('inventory_availability_outbox',[
            'product_id'=>$row['product_id'],'version'=>$row['version'],'available'=>$row['available'],'closed'=>$row['closed'],
        ]);
    }
}
