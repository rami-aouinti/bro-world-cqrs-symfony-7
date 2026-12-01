<?php

declare(strict_types=1);

namespace App\Inventory\Application\Query;

use App\Shared\Application\Query\QueryHandlerInterface;
final class GetStockHandler implements QueryHandlerInterface
{
    public function __construct(private readonly StockReadRepository $repository) {}
    public function __invoke(GetStockQuery $query): array { return $this->repository->find($query->productId); }
}
