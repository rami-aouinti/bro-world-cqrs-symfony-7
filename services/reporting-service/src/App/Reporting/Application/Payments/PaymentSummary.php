<?php

declare(strict_types=1);

namespace App\Reporting\Application\Payments;

final readonly class PaymentSummary
{
    /** @param list<array{day: string, currency: string, amountMinor: string, captureCount: int}> $days */
    public function __construct(
        public array $days,
        public ?string $latestIngestedAt,
    ) {}
}
