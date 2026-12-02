<?php

declare(strict_types=1);

namespace App\Shared\Contract\Billing;

final readonly class InvoiceIssued
{
    public const ROUTING_KEY = 'billing.invoice.issued.v1';

    public function __construct(
        public string $eventId,
        public string $invoiceId,
        public string $orderId,
        public string $invoiceNumber,
        public string $issuedAt,
    ) {
    }
}
