<?php

declare(strict_types=1);

namespace App\Billing\Application\Invoice;

final readonly class InvoiceView
{
    /** @param array<string, mixed> $snapshot */
    public function __construct(
        public string $id,
        public string $number,
        public string $orderId,
        public string $issuedAt,
        public array $snapshot,
        public bool $documentReady = false,
    ) {
    }
}
