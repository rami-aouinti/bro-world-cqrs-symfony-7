<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use Broadway\EventStore\EventStore;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Event\ProductCreated;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final class ProductReplayService
{
    public function __construct(private readonly EventStore $eventStore, private readonly Connection $connection, private readonly ProductProjector $projector, private readonly ProductListingCache $listings) {}

    public function history(string $id, ?int $until = null): array
    {
        $product = new Product();
        $events = [];
        foreach ($this->eventStore->load($id) as $message) {
            if ($until !== null && $message->getPlayhead() > $until) { break; }
            $product->initializeState(new \Broadway\Domain\DomainEventStream([$message]));
            $events[] = ['playhead' => $message->getPlayhead(), 'type' => $message->getType(),
                'recorded_on' => $message->getRecordedOn()->toString(), 'payload' => $message->getPayload()->serialize()];
        }
        if ($events === [] || ($until !== null && $product->getPlayhead() !== $until)) {
            throw new \InvalidArgumentException('Requested version does not exist.');
        }
        return ['events' => $events, 'state' => $product->snapshotState()];
    }

    /** Maintenance only: stop API writes and workers before rebuilding. */
    public function rebuild(?string $id = null): int
    {
        $count = $this->connection->transactional(function () use ($id): int {
            if ($id === null) {
                $ids = $this->connection->fetchFirstColumn('SELECT uuid FROM events WHERE type = ?', [str_replace('\\', '.', ProductCreated::class)]);
                $this->connection->executeStatement('DELETE FROM catalog_products');
                $ids = array_map(static fn(string $bytes): string => Uuid::fromBytes($bytes)->toString(), $ids);
            } else {
                $ids = [$id];
                $this->connection->delete('catalog_products', ['id' => $id]);
            }
            foreach ($ids as $productId) {
                $product = new Product();
                foreach ($this->eventStore->load($productId) as $message) {
                    $product->initializeState(new \Broadway\Domain\DomainEventStream([$message]));
                    ($this->projector)($message);
                }
            }
            return count($ids);
        });
        $this->listings->invalidate('sql');
        return $count;
    }
}
