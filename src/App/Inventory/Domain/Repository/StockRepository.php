<?php

declare(strict_types=1);

namespace App\Inventory\Domain\Repository;

use App\Inventory\Domain\Stock;
interface StockRepository
{
    public function get(string $productId): Stock;
    public function store(Stock $stock): void;
}
