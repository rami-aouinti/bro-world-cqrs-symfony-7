<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Repository;

use App\Catalog\Domain\Product;

interface ProductRepositoryInterface
{
    public function store(Product $product): void;
    public function get(string $id): Product;
}
