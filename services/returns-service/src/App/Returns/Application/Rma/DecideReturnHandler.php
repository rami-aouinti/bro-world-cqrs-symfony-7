<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class DecideReturnHandler implements CommandHandlerInterface
{
    public function __construct(private ReturnWriteRepository $repository)
    {
    }

    public function __invoke(DecideReturn $message): void
    {
        $this->repository->decide($message);
    }
}
