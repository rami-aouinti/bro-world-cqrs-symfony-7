<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class RequestReturnHandler implements CommandHandlerInterface
{
    public function __construct(private ReturnWriteRepository $repository)
    {
    }

    public function __invoke(RequestReturn $message): void
    {
        $this->repository->create($message);
    }
}
