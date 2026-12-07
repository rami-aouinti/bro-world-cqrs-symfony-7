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
use App\Catalog\Infrastructure\Reliability\CatalogOutbox;
use Broadway\Domain\Metadata;
use Broadway\Domain\DomainEventStream;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\RequestStack;

final class ProductStore extends EventSourcingRepository implements ProductRepositoryInterface
{
    public function __construct(
        private readonly EventStore $eventStore,
        EventBus $eventBus,
        private readonly ProductSnapshotStore $snapshots,
        private readonly LoggerInterface $logger,
        private readonly Connection $connection,
        private readonly CatalogOutbox $outbox,
        private readonly RequestStack $requests
    ) {
        parent::__construct($eventStore, $eventBus, Product::class, new PublicConstructorAggregateFactory());
    }

    public function store(Product $product): void
    {
        $messages = iterator_to_array($product->getUncommittedEvents());
        if ($messages === []) { return; }
        $request = $this->requests->getCurrentRequest();
        $correlation = $request?->headers->get('X-Correlation-ID');
        $correlation = is_string($correlation) && Uuid::isValid($correlation) ? Uuid::fromString($correlation)->toString() : Uuid::uuid4()->toString();
        $causation = Uuid::uuid4()->toString();
        $messages = array_map(static fn($message) => $message->andMetadata(new Metadata([
            'correlation_id' => $correlation, 'causation_id' => $causation,
            'event_id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'catalog:' . $message->getId() . ':' . $message->getPlayhead())->toString(),
        ])), $messages);
        // Same DBAL connection as Broadway; its append transaction is nested.
        $this->connection->transactional(function () use ($product, $messages, $correlation, $causation): void {
            $this->eventStore->append($product->getAggregateRootId(), new DomainEventStream($messages));
            foreach ($messages as $message) {
                $this->outbox->append($message, $correlation, $causation);
            }
        });
        // Do not call parent::save(): its event bus would publish outside the outbox.
        // Snapshot is derived data, written only after the authoritative append.
        // Detect a crossed interval even when one command appends multiple events.
        // No additional database query is needed on the command path.
        $eventCount = $product->getPlayhead() + 1;
        $previousCount = $eventCount - count($messages);
        if (intdiv($eventCount, 5) > intdiv($previousCount, 5)) {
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
            if ($product !== null) {
                $product->initializeState($this->eventStore->loadFromPlayhead($id, $product->getPlayhead() + 1));
                return $product;
            }
        } catch (\Exception $e) {
            // Snapshots are disposable derived data. A fresh aggregate must be
            // reconstructed if snapshot hydration or incremental replay fails.
            $this->logger->warning('Catalog snapshot replay ignored', [
                'product_id' => $id,
                'exception_class' => $e::class,
            ]);
        }

        // Intentionally outside the catch: authoritative replay failures must
        // propagate, not be hidden or retried indefinitely.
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
