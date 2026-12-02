<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

enum PaymentMovementStatus: string
{
    case Captured = 'captured';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function isRefund(): bool
    {
        return $this !== self::Captured;
    }
}
