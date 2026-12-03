<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Reliability;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged, ProductPublished, ProductArchived, ProductDetailsChanged, ProductLifecycleChanged};
use App\Catalog\Infrastructure\ReadModel\ProductProjector;
use App\Catalog\Infrastructure\ReadModel\ProductListingCache;
use Broadway\Domain\DomainMessage;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'events', priority: 20)]
final class CatalogInboxConsumer
{
    public function __construct(private readonly Connection $connection, private readonly ProductProjector $projector, private readonly ProductListingCache $listings) {}

    public function __invoke(DomainMessage $message): void
    {
        $payload = $message->getPayload();
        if (!$payload instanceof ProductCreated && !$payload instanceof ProductPriceChanged
            && !$payload instanceof ProductPublished && !$payload instanceof ProductArchived && !$payload instanceof ProductDetailsChanged && !$payload instanceof ProductLifecycleChanged) { return; }
        $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'catalog:' . $message->getId() . ':' . $message->getPlayhead())->toString();
        $this->connection->transactional(function () use ($message, $eventId): void {
            try {
                $this->connection->insert('catalog_inbox', [
                    'consumer' => 'product_projection', 'event_id' => $eventId,
                    'aggregate_id' => $message->getId(), 'playhead' => $message->getPlayhead(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return;
            }
            // If the projection fails, the inbox insert rolls back as well.
            ($this->projector)($message);
        });
        // Invalidate only after the SQL transaction commits, including safe redelivery.
        $this->listings->invalidate('sql');
    }
}
