<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Repository;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use Broadway\EventHandling\EventBus;
use Broadway\EventStore\EventStore;
use Broadway\EventSourcing\EventSourcingRepository;
use Broadway\EventSourcing\AggregateFactory\PublicConstructorAggregateFactory;

final class ProductStore extends EventSourcingRepository implements ProductRepositoryInterface
{
    public function __construct(EventStore $eventStore, EventBus $eventBus)
    {
        parent::__construct($eventStore, $eventBus, Product::class, new PublicConstructorAggregateFactory());
    }

    public function store(Product $product): void { $this->save($product); }

    public function get(string $id): Product
    {
        $product = $this->load($id);
        if (!$product instanceof Product) {
            throw new \InvalidArgumentException('Not a product stream.');
        }
        return $product;
    }
}
