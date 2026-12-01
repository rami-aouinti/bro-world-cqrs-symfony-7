<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Catalog\Domain\Event\{ProductCreated,ProductArchived};
use App\Inventory\Domain\Stock;
use App\Inventory\Domain\Repository\StockRepository;
use Broadway\Domain\DomainMessage;
use Broadway\Repository\AggregateNotFoundException;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'inventory_catalog')]
final class CatalogLifecycleConsumer
{
    public function __construct(private readonly StockRepository $stocks, private readonly Connection $connection) {}
    public function __invoke(DomainMessage $message): void
    {
        $event=$message->getPayload();
        if (!$event instanceof ProductCreated && !$event instanceof ProductArchived) { return; }
        $this->connection->transactional(function () use ($event): void {
            try { $stock=$this->stocks->get($event->id); }
            catch (AggregateNotFoundException $e) {
                // A reordered archive must close the stock even before creation arrives.
                $stock=Stock::open($event->id);
            }
            if ($event instanceof ProductArchived) { $stock->close(); }
            $this->stocks->store($stock);
        });
    }
}
