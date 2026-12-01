<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Application\Query\QueryHandlerInterface;

final class SearchProductsHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ProductSearchInterface $search) {}
    public function __invoke(SearchProductsQuery $query): array { return $this->search->search($query); }
}
