<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class InspectReturnHandler implements CommandHandlerInterface
{
    public function __construct(private ReturnWriteRepository $repository)
    {
    }

    public function __invoke(InspectReturn $command): void
    {
        $this->repository->inspect($command);
    }
}
