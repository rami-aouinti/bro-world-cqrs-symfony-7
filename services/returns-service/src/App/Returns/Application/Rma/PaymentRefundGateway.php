<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

interface PaymentRefundGateway
{
    /** Returns the confirmed Payment aggregate version. */
    public function refund(string $orderId, string $operationId, int $cents, string $authorization): int;
}
