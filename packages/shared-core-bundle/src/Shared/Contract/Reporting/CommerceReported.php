<?php

declare(strict_types=1);

namespace App\Shared\Contract\Reporting;

final readonly class CommerceReported
{
    public const ORDER = 'order.reporting.paid.v1';
    public const INVOICE = 'billing.reporting.invoice_issued.v1';
    public const CREDIT = 'billing.reporting.credit_issued.v1';

    /** @param list<array{productId: string, units: int, brandId?: ?string, categoryIds?: list<string>}> $lines */
    public function __construct(
        public string $type,
        public string $id,
        public string $occurredAt,
        public string $currency,
        public int $amountMinor,
        public ?string $country = null,
        public array $lines = [],
    ) {}
}
