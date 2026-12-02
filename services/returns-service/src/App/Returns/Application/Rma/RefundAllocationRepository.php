<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface RefundAllocationRepository
{
    public function allocate(AllocateRefund $command): void;
}
