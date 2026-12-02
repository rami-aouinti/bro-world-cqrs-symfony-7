<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface RefundPricing
{
    public function allocation(string $returnId, string $orderId, string $authorization): AllocateRefund;
}
