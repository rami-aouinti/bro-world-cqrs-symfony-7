<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Application\Query\ProductReadRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\DBAL\Connection;

final class ProductReadRepository implements ProductReadRepositoryInterface
{
    public function __construct(private readonly Connection $connection) {}

    public function find(string $id): array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM catalog_products WHERE id = ?', [$id]);
        if ($row === false) { throw new NotFoundException(); }
        return $row;
    }

    public function all(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM catalog_products ORDER BY name, id LIMIT 100');
    }
}
