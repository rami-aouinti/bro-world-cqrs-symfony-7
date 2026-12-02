<?php

declare(strict_types=1);

namespace App\Billing\Application\CreditNote;

final readonly class ConfirmedRefund
{
    public function __construct(
        public string $returnId,
        public int $grossMinor,
        public string $currency,
        public int $paymentVersion,
    ) {
    }
}
