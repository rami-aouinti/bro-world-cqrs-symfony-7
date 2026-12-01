<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Reliability;

use Broadway\Domain\DomainMessage;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final class CatalogOutbox
{
    public function __construct(private readonly Connection $connection) {}

    public function append(DomainMessage $message, string $correlationId, string $causationId): void
    {
        $this->connection->insert('catalog_outbox', [
            'event_id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'catalog:' . $message->getId() . ':' . $message->getPlayhead())->toString(),
            'aggregate_id' => $message->getId(),
            'playhead' => $message->getPlayhead(),
            'correlation_id' => $correlationId,
            'causation_id' => $causationId,
        ]);
    }

    public function pending(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM catalog_outbox WHERE published_at IS NULL');
    }
}
