<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Application\Query\QueryHandlerInterface;

final class ProductPageHandler implements QueryHandlerInterface
{
    public function __construct(private readonly ProductReadRepositoryInterface $repository) {}
    public function __invoke(ProductPageQuery $query): array { return $this->repository->page($query); }
}
