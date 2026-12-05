<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use App\Inventory\Domain\Event\{StockOpened,StockReceived,StockReserved,StockReleased,StockConfirmed,StockClosed,StockAdjusted};
use App\Inventory\Domain\Exception\StockConflict;
use Broadway\EventSourcing\EventSourcedAggregateRoot;
use Ramsey\Uuid\Uuid;

final class Stock extends EventSourcedAggregateRoot
{
    private string $id;
    private string $productId;
    private int $onHand = 0;
    private int $reserved = 0;
    private bool $closed = false;
    private array $reservations = [];

    public static function idFor(string $productId): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, 'inventory:' . Uuid::fromString($productId)->toString())->toString();
    }

    public static function open(string $productId): self
    {
        $stock = new self();
        $productId = Uuid::fromString($productId)->toString();
        $stock->apply(new StockOpened(self::idFor($productId), $productId));
        return $stock;
    }

    public function receive(int $quantity): void
    {
        $this->positive($quantity);
        if ($this->closed || $quantity > 1000000000 - $this->onHand) { throw new StockConflict('Stock closed or capacity exceeded.'); }
        $this->apply(new StockReceived($this->id, $quantity));
    }

    public function adjustPhysical(int $target,string $requestId):void
    {
        $requestId=Uuid::fromString($requestId)->toString();
        if($target<0||$target>1000000000)throw new \InvalidArgumentException('Physical stock outside allowed range');
        if($this->closed||$target<$this->reserved)throw new StockConflict('Stock closed or target below reserved quantity');
        if($target!==$this->onHand)$this->apply(new StockAdjusted($this->id,$target-$this->onHand,$requestId));
    }

    protected function applyStockAdjusted(StockAdjusted $e):void{$this->onHand+=$e->delta;}

    public function reserve(string $reservationId, int $quantity): void
    {
        $this->positive($quantity);
        $reservationId = Uuid::fromString($reservationId)->toString();
        if (isset($this->reservations[$reservationId])) {
            $r = $this->reservations[$reservationId];
            if ($r['quantity'] === $quantity && $r['status'] === 'reserved') { return; }
            throw new StockConflict('Reservation ID already used.');
        }
        if ($this->closed || $quantity > $this->onHand - $this->reserved) { throw new StockConflict('Insufficient available stock or closed product.'); }
        $this->apply(new StockReserved($this->id, $reservationId, $quantity));
    }

    public function release(string $reservationId): void { $this->finish($reservationId, false); }
    public function confirm(string $reservationId): void { $this->finish($reservationId, true); }
    public function close(): void { if (!$this->closed) { $this->apply(new StockClosed($this->id)); } }

    private function finish(string $reservationId, bool $confirm): void
    {
        $reservationId = Uuid::fromString($reservationId)->toString();
        $r = $this->reservations[$reservationId] ?? null;
        $target = $confirm ? 'confirmed' : 'released';
        if ($r !== null && $r['status'] === $target) { return; }
        if ($r === null || $r['status'] !== 'reserved') { throw new StockConflict('Reservation not active.'); }
        $this->apply($confirm ? new StockConfirmed($this->id,$reservationId,$r['quantity']) : new StockReleased($this->id,$reservationId,$r['quantity']));
    }

    private function positive(int $quantity): void
    {
        if ($quantity < 1 || $quantity > 1000000000) { throw new \InvalidArgumentException('Quantity outside allowed range.'); }
    }

    protected function applyStockOpened(StockOpened $e): void { $this->id=$e->id; $this->productId=$e->productId; }
    protected function applyStockReceived(StockReceived $e): void { $this->onHand += $e->quantity; }
    protected function applyStockReserved(StockReserved $e): void { $this->reserved += $e->quantity; $this->reservations[$e->reservationId]=['quantity'=>$e->quantity,'status'=>'reserved']; }
    protected function applyStockReleased(StockReleased $e): void { $this->reserved -= $e->quantity; $this->reservations[$e->reservationId]['status']='released'; }
    protected function applyStockConfirmed(StockConfirmed $e): void { $this->reserved -= $e->quantity; $this->onHand -= $e->quantity; $this->reservations[$e->reservationId]['status']='confirmed'; }
    protected function applyStockClosed(StockClosed $e): void { $this->closed=true; }

    public function getAggregateRootId(): string { return $this->id; }
    public function state(): array { return ['id'=>$this->id,'product_id'=>$this->productId,'on_hand'=>$this->onHand,'reserved'=>$this->reserved,'available'=>$this->onHand-$this->reserved,'closed'=>$this->closed,'version'=>$this->getPlayhead()]; }
}
