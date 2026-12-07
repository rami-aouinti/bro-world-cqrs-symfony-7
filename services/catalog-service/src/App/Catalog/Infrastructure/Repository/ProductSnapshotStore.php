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
        if (!is_array($state)
            || ($state['id'] ?? null) !== $id
            || ($state['playhead'] ?? null) !== (int) $row['playhead']
            || !is_string($state['name'] ?? null)
            || !is_int($state['cents'] ?? null)
            || !is_string($state['currency'] ?? null)
            || !is_string($state['status'] ?? null)
            || (isset($state['sku']) && !is_string($state['sku']))
            || (isset($state['description']) && !is_string($state['description']))
            || (array_key_exists('legacy', $state) && !is_bool($state['legacy']))) {
            throw new \RuntimeException('Invalid snapshot identity, version or state structure.');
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

    /**
     * Repair only the exact row observed before replay. Never replace a concurrent
     * snapshot update, including one at the same playhead.
     * @return array{playhead: int, state: string}|null
     */
    public function repairCandidate(string $id): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT playhead, state FROM catalog_product_snapshots WHERE product_id = ?', [$id]
        );
        return $row === false ? null : ['playhead' => (int) $row['playhead'], 'state' => (string) $row['state']];
    }

    /** @param array{playhead: int, state: string}|null $observed */
    public function repair(Product $product, ?array $observed): bool
    {
        $state = $product->snapshotState();
        $json = json_encode($state, JSON_THROW_ON_ERROR);
        return $this->connection->transactional(function () use ($state, $json, $observed): bool {
            $row = $this->connection->fetchAssociative(
                'SELECT playhead, state FROM catalog_product_snapshots WHERE product_id = ? FOR UPDATE', [$state['id']]
            );
            $current = $row === false ? null : ['playhead' => (int) $row['playhead'], 'state' => (string) $row['state']];
            if ($current !== $observed || ($current !== null && $current['playhead'] > $state['playhead'])) {
                return false;
            }
            if ($current === null) {
                $this->connection->insert('catalog_product_snapshots', [
                    'product_id' => $state['id'], 'playhead' => $state['playhead'], 'state' => $json,
                ]);
            } else {
                $this->connection->update('catalog_product_snapshots', [
                    'playhead' => $state['playhead'], 'state' => $json,
                ], ['product_id' => $state['id']]);
            }
            return true;
        });
    }

    public function delete(string $id): void
    {
        $this->connection->delete('catalog_product_snapshots', ['product_id' => $id]);
    }
}
