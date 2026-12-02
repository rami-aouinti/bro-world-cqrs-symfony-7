<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class ExecuteRefundHandler implements CommandHandlerInterface
{
    public function __construct(private RefundExecution $refunds)
    {
    }

    public function __invoke(ExecuteRefund $command): void
    {
        $this->refunds->execute($command);
    }
}
