<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface RefundExecution
{
    public function execute(ExecuteRefund $command): void;
}
