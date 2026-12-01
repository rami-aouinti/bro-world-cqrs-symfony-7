<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Repository;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use Broadway\EventHandling\EventBus;
use Broadway\EventStore\EventStore;
use Broadway\EventSourcing\EventSourcingRepository;
use Broadway\EventSourcing\AggregateFactory\PublicConstructorAggregateFactory;
use Psr\Log\LoggerInterface;

final class ProductStore extends EventSourcingRepository implements ProductRepositoryInterface
{
    public function __construct(
        private readonly EventStore $eventStore,
        EventBus $eventBus,
        private readonly ProductSnapshotStore $snapshots,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($eventStore, $eventBus, Product::class, new PublicConstructorAggregateFactory());
    }

    public function store(Product $product): void
    {
        parent::save($product);
        // Snapshot is derived data, written only after the authoritative append.
        if (($product->getPlayhead() + 1) % 5 === 0) {
            try {
                $this->snapshots->save($product);
            } catch (\Exception $e) {
                $this->logger->warning('Catalog snapshot write failed', ['exception' => $e]);
            }
        }
    }

    public function get(string $id): Product
    {
        try {
            $product = $this->snapshots->find($id);
        } catch (\Exception $e) {
            $this->logger->warning('Catalog snapshot ignored', ['exception' => $e]);
            $product = null;
        }
        if ($product !== null) {
            $product->initializeState($this->eventStore->loadFromPlayhead($id, $product->getPlayhead() + 1));
            return $product;
        }
        return $this->loadFull($id);
    }

    public function loadFull(string $id): Product
    {
        $product = parent::load($id);
        if (!$product instanceof Product) {
            throw new \InvalidArgumentException('Not a product stream.');
        }
        return $product;
    }
}
