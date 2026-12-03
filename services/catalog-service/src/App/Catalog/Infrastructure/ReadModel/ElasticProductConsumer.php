<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use Broadway\Domain\DomainMessage;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'events', priority: 15)]
final class ElasticProductConsumer
{
    public function __construct(private readonly Connection $connection, private readonly ElasticProductIndex $index, private readonly ProductListingCache $listings, private readonly SearchCandidateCache $candidates) {}
    public function __invoke(DomainMessage $message): void
    {
        if (!str_starts_with($message->getType(), 'App.Catalog.Domain.Event.Product')) { return; }
        // SQL inbox handler has priority 20 and commits first.
        $row = $this->connection->fetchAssociative('SELECT * FROM catalog_products WHERE id = ?', [$message->getId()]);
        if ($row === false || (int) $row['version'] < $message->getPlayhead()) { throw new \RuntimeException('SQL projection not ready.'); }
        $this->index->put($row, true);
        $this->listings->invalidate('elastic');
        $this->candidates->invalidate();
    }
}
