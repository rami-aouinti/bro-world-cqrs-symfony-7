<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Command\CommandInterface;

final readonly class AllocateRefund implements CommandInterface
{
    /** @param array<string, array{unit_cents: int, quantity: int}> $purchased */
    public function __construct(
        public string $returnId,
        public string $orderId,
        public int $capturedCents,
        public string $currency,
        public array $purchased,
    ) {
        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new \InvalidArgumentException('Invalid capture currency.');
        }
    }
}
