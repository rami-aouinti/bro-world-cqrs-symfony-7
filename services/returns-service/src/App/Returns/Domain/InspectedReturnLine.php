<?php

declare(strict_types=1);

namespace App\Returns\Domain;

final readonly class InspectedReturnLine
{
    public function __construct(public int $received, public int $accepted)
    {
        if ($received < 0 || $accepted < 0 || $accepted > $received) {
            throw new \InvalidArgumentException('Accepted quantity must be between zero and received quantity.');
        }
    }
}
