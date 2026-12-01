<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

interface ProductSearchInterface
{
    public function search(SearchProductsQuery $query): array;
}
