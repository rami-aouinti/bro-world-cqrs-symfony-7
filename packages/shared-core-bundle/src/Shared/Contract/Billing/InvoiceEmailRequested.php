<?php

declare(strict_types=1);

namespace App\Shared\Contract\Billing;

final readonly class InvoiceEmailRequested
{
    public const ROUTING_KEY = 'billing.invoice.email_requested.v1';

    public function __construct(
        public string $eventId,
        public string $invoiceNumber,
        public string $recipient,
    ) {
    }
}
