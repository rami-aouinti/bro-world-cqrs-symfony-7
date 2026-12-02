<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class AllocateRefundHandler implements CommandHandlerInterface
{
    public function __construct(private RefundAllocationRepository $allocations)
    {
    }

    public function __invoke(AllocateRefund $command): void
    {
        $this->allocations->allocate($command);
    }
}
