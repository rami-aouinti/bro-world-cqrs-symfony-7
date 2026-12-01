<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Application\Query\QueryInterface;

final readonly class SearchProductsQuery implements QueryInterface
{
    public function __construct(public string $term, public ProductPageQuery $filters)
    {
        if (strlen($term) > 200) { throw new \InvalidArgumentException('Search term too long.'); }
    }
}
