<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query\ListProducts;

use App\Shared\Application\Query\QueryHandlerInterface;
use App\Catalog\Application\Query\ProductReadRepositoryInterface;

final class ListProductsHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ProductReadRepositoryInterface $repository) {}

    public function __invoke(ListProductsQuery $query): array
    {
        return $this->repository->all();
    }
}
