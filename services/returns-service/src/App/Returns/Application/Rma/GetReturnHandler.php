<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetReturnHandler implements QueryHandlerInterface
{
    public function __construct(private ReturnReadRepository $repository)
    {
    }

    /** @return array<string, mixed>|null */
    public function __invoke(GetReturn $message): ?array
    {
        return $this->repository->find($message);
    }
}
