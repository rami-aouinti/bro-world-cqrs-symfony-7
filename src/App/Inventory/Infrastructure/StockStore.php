<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Inventory\Domain\Stock;
use App\Inventory\Domain\Repository\StockRepository;
use Broadway\EventStore\EventStore;
use Broadway\EventStore\EventStreamNotFoundException;
use Broadway\Repository\AggregateNotFoundException;
use Broadway\Domain\DomainEventStream;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final class StockStore implements StockRepository
{
    public function __construct(private readonly EventStore $eventStore, private readonly Connection $connection) {}

    public function get(string $productId): Stock
    {
        $id = Stock::idFor($productId);
        try { $stream = $this->eventStore->load($id); }
        catch (EventStreamNotFoundException $e) { throw AggregateNotFoundException::create($id,$e); }
        $stock = new Stock();
        $stock->initializeState($stream);
        return $stock;
    }

    public function store(Stock $stock): void
    {
        $messages = iterator_to_array($stock->getUncommittedEvents());
        if (!$messages) { return; }
        $this->connection->transactional(function () use ($stock,$messages): void {
            $this->eventStore->append($stock->getAggregateRootId(),new DomainEventStream($messages));
            foreach ($messages as $m) {
                $this->connection->insert('inventory_outbox',[
                    'event_id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'inventory-event:'.$m->getId().':'.$m->getPlayhead())->toString(),
                    'aggregate_id'=>$m->getId(),'playhead'=>$m->getPlayhead()
                ]);
            }
        });
    }
}
