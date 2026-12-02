<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface OrderEligibility
{
    /** @return array<string, int> */
    public function quantities(string $orderId, string $authorization): array;
}
