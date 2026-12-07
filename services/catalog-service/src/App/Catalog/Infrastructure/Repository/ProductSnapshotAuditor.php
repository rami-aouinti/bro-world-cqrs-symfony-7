<?php
declare(strict_types=1);

namespace App\Catalog\Infrastructure\Repository;

use App\Catalog\Domain\Product;
use Broadway\Domain\DomainEventStream;
use Broadway\EventStore\EventStore;

final readonly class ProductSnapshotAuditor
{
    public function __construct(private EventStore $eventStore, private ProductSnapshotStore $snapshots) {}

    /** @return array{status: string, snapshot_playhead: ?int, event_playhead: int, product: Product} */
    public function inspect(string $id): array
    {
        $snapshot = null;
        $invalid = false;
        try {
            $snapshot = $this->snapshots->find($id);
        } catch (\Exception) {
            $invalid = true;
        }

        $snapshotPlayhead = $snapshot?->getPlayhead();
        $product = new Product();
        $matched = false;
        foreach ($this->eventStore->load($id) as $message) {
            $product->initializeState(new DomainEventStream([$message]));
            if ($product->getAggregateRootId() !== $id) {
                throw new \RuntimeException('Authoritative stream identity mismatch.');
            }
            if ($snapshotPlayhead !== null && $product->getPlayhead() === $snapshotPlayhead) {
                $matched = $product->snapshotState() === $snapshot->snapshotState();
            }
        }

        $playhead = $product->getPlayhead();
        if ($playhead < 0) {
            throw new \RuntimeException('Empty authoritative product stream.');
        }
        $status = match (true) {
            $invalid => 'invalid',
            $snapshot === null => 'missing',
            !$matched => 'inconsistent',
            $snapshotPlayhead < $playhead => 'behind',
            default => 'valid',
        };

        return [
            'status' => $status,
            'snapshot_playhead' => $snapshotPlayhead,
            'event_playhead' => $playhead,
            'product' => $product,
        ];
    }
}
