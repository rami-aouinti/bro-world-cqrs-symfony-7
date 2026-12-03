<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\ReadModel;

use App\Catalog\Application\Query\ProductReadRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\DBAL\Connection;
use App\Catalog\Application\Query\{ProductPageQuery,ProductFilterExpression};

final class ProductReadRepository implements ProductReadRepositoryInterface
{
    public function __construct(private readonly Connection $connection, private readonly ProductCache $cache, private readonly ProductListingCache $listings) {}

    public function find(string $id): array
    {
        $version = $this->connection->fetchOne('SELECT version FROM catalog_products WHERE id = ?', [$id]);
        if ($version === false) { throw new NotFoundException(); }
        return $this->cache->remember($id, (int) $version, function () use ($id): array {
            $row = $this->connection->fetchAssociative('SELECT * FROM catalog_products WHERE id = ?', [$id]);
            if ($row === false) { throw new NotFoundException(); }
            return $row;
        });
    }

    public function page(ProductPageQuery $query): array
    {
        return $this->listings->remember('sql', get_object_vars($query), fn(): array => $this->loadPage($query));
    }

    private function loadPage(ProductPageQuery $query): array
    {
        $conditions = [];
        $params = [];
        foreach (['status' => $query->status, 'currency' => $query->currency] as $column => $value) {
            if ($value !== null) { $conditions[] = $column . ' = ?'; $params[] = $value; }
        }
        if ($query->minCents !== null) { $conditions[] = 'cents >= ?'; $params[] = $query->minCents; }
        if ($query->maxCents !== null) { $conditions[] = 'cents <= ?'; $params[] = $query->maxCents; }
        if ($query->expression !== null) { $conditions[] = ProductFilterExpression::sql($query->expression,$params); }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $order = match ($query->sort) { 'price_asc' => 'cents ASC, id ASC', 'price_desc' => 'cents DESC, id ASC', 'name_desc' => 'name DESC, id ASC', default => 'name ASC, id ASC' };
        $offset = ($query->page - 1) * $query->limit;
        $total = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM catalog_products' . $where, $params);
        $items = $this->connection->fetchAllAssociative('SELECT id, name, sku, cents, currency, status, version FROM catalog_products' . $where . ' ORDER BY ' . $order . ' LIMIT ' . $query->limit . ' OFFSET ' . $offset, $params);
        return ['items' => $items, 'total' => $total, 'page' => $query->page, 'limit' => $query->limit];
    }

    public function all(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM catalog_products ORDER BY name, id LIMIT 100');
    }
}
