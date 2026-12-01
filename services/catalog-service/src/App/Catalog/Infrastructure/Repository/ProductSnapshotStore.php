<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Repository;

use App\Catalog\Domain\Product;
use Doctrine\DBAL\Connection;

final class ProductSnapshotStore
{
    public function __construct(private readonly Connection $connection) {}

    public function find(string $id): ?Product
    {
        $row = $this->connection->fetchAssociative('SELECT playhead, state FROM catalog_product_snapshots WHERE product_id = ?', [$id]);
        if ($row === false) { return null; }
        $state = json_decode($row['state'], true, 512, JSON_THROW_ON_ERROR);
        if ($state['id'] !== $id || $state['playhead'] !== (int) $row['playhead']) {
            throw new \RuntimeException('Snapshot identity/version mismatch.');
        }
        return Product::fromSnapshot($state);
    }

    public function save(Product $product): void
    {
        $state = $product->snapshotState();
        $this->connection->executeStatement(
            'INSERT INTO catalog_product_snapshots (product_id, playhead, state) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE state = IF(VALUES(playhead) > playhead, VALUES(state), state), playhead = GREATEST(playhead, VALUES(playhead))',
            [$state['id'], $state['playhead'], json_encode($state, JSON_THROW_ON_ERROR)]
        );
    }

    public function delete(string $id): void
    {
        $this->connection->delete('catalog_product_snapshots', ['product_id' => $id]);
    }
}
