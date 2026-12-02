<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Returns\Domain\ReturnRequest;
use App\Shared\Application\Command\CommandInterface;

final readonly class RequestReturn implements CommandInterface
{
    /** @param array<string, int> $orderedQuantities Trusted Order data for this owner and order. */
    public function __construct(public ReturnRequest $request, public string $ownerHash, public array $orderedQuantities)
    {
    }
}
