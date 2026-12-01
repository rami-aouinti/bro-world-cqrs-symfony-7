<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

interface ProductReadRepositoryInterface
{
    public function find(string $id): array;
    public function all(): array;
    public function page(ProductPageQuery $query): array;
}
