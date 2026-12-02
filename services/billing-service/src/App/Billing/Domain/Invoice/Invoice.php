<?php

declare(strict_types=1);

namespace App\Billing\Domain\Invoice;

use DateTimeImmutable;

final readonly class Invoice
{
    private function __construct(
        public string $id,
        public string $number,
        public InvoiceSnapshot $snapshot,
        public DateTimeImmutable $issuedAt,
    ) {
    }

    public static function issue(InvoiceSnapshot $snapshot, int $sequence, DateTimeImmutable $issuedAt): self
    {
        return new self($snapshot->orderId, sprintf('INV-%010d', $sequence), $snapshot, $issuedAt);
    }
}
