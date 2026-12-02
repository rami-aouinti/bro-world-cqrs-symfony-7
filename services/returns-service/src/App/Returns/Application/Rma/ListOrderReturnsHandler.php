<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListOrderReturnsHandler implements QueryHandlerInterface
{
    public function __construct(private ReturnReadRepository $repository)
    {
    }

    /** @return list<array<string, mixed>> */
    public function __invoke(ListOrderReturns $query): array
    {
        return $this->repository->listForOrder($query);
    }
}
