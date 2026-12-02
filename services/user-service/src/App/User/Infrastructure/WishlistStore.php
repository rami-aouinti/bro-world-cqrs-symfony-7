<?php
declare(strict_types=1);

namespace App\User\Infrastructure;

use Doctrine\DBAL\Connection;

final readonly class WishlistStore
{
    public function __construct(private Connection $db) {}

    public function read(string $ownerId): array
    {
        $json = $this->db->fetchOne('SELECT product_ids FROM customer_wishlists WHERE owner_id = ?', [$ownerId]);
        return $json === false ? [] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function update(string $ownerId, callable $change): void
    {
        $this->db->transactional(function () use ($ownerId, $change): void {
            $this->db->executeStatement(
                'INSERT INTO customer_wishlists (owner_id, product_ids) VALUES (?, ?) ON DUPLICATE KEY UPDATE owner_id = owner_id',
                [$ownerId, '[]'],
            );
            $json = $this->db->fetchOne(
                'SELECT product_ids FROM customer_wishlists WHERE owner_id = ? FOR UPDATE',
                [$ownerId],
            );
            $ids = $change(json_decode($json, true, 512, JSON_THROW_ON_ERROR));
            $this->db->update('customer_wishlists', ['product_ids' => json_encode($ids, JSON_THROW_ON_ERROR)], ['owner_id' => $ownerId]);
        });
    }
}
