<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged, ProductPublished, ProductArchived, ProductDetailsChanged, ProductLifecycleChanged};
use Broadway\Domain\DomainMessage;
use Doctrine\DBAL\Connection;

final class ProductProjector
{
    public function __construct(private readonly Connection $connection) {}

    public function __invoke(DomainMessage $message): void
    {
        $event = $message->getPayload();
        $version = $message->getPlayhead();
        if ($event instanceof ProductCreated) {
            $this->connection->executeStatement(
                'INSERT INTO catalog_products (id, name, cents, currency, status, version) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id',
                [$event->id, $event->name, $event->cents, $event->currency, 'draft', $version]
            );
            return;
        }
        $changes = match (true) {
            $event instanceof ProductDetailsChanged => ['sku' => $event->sku, 'description' => $event->description],
            $event instanceof ProductPriceChanged => ['cents' => $event->cents, 'currency' => $event->currency],
            $event instanceof ProductLifecycleChanged => ['status' => $event->to],
            $event instanceof ProductPublished => ['status' => 'published'],
            $event instanceof ProductArchived => ['status' => 'archived'],
            default => null,
        };
        if ($changes === null) { return; }
        $assignments = implode(', ', array_map(static fn(string $column): string => $column . ' = ?', array_keys($changes)));
        $affected = $this->connection->executeStatement(
            'UPDATE catalog_products SET ' . $assignments . ', version = ? WHERE id = ? AND version = ?',
            [...array_values($changes), $version, $event->id, $version - 1]
        );
        if ($affected === 0) {
            $current = $this->connection->fetchOne('SELECT version FROM catalog_products WHERE id = ?', [$event->id]);
            if ($current === false || (int) $current < $version) {
                throw new \RuntimeException('Projection gap; retry after preceding event.');
            }
        }
    }
}
