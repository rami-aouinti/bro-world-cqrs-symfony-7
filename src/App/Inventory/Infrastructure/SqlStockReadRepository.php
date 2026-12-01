<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Inventory\Application\Query\StockReadRepository;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\DBAL\Connection;
final class SqlStockReadRepository implements StockReadRepository
{
    public function __construct(private readonly Connection $connection) {}
    public function find(string $productId): array
    {
        $row=$this->connection->fetchAssociative('SELECT *, on_hand-reserved AS available FROM inventory_stock WHERE product_id=?',[$productId]);
        if ($row===false) { throw new NotFoundException(); }
        return $row;
    }
}
