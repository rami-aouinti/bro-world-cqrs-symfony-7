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
        public ?string $invoiceId = null,
        public ?string $sha256 = null,
        public bool $paymentConfirmed = false,
    ) {
    }
}
