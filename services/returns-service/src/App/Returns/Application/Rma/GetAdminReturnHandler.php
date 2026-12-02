<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetAdminReturnHandler implements QueryHandlerInterface
{
    public function __construct(private ReturnReadRepository $repository)
    {
    }

    /** @return array<string, mixed>|null */
    public function __invoke(GetAdminReturn $query): ?array
    {
        return $this->repository->findForAdmin($query);
    }
}
