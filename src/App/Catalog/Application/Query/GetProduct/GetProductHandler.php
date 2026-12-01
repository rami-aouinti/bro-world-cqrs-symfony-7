<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query\GetProduct;

use App\Shared\Application\Query\QueryHandlerInterface;
use App\Catalog\Application\Query\ProductReadRepositoryInterface;

final class GetProductHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ProductReadRepositoryInterface $repository) {}

    public function __invoke(GetProductQuery $query): array
    {
        return $this->repository->find($query->id);
    }
}
