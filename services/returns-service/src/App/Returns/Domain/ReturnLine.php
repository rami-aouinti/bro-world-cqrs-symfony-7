<?php

declare(strict_types=1);

namespace App\Returns\Domain;

final readonly class ReturnLine
{
    public string $orderLineId;

    public function __construct(string $orderLineId, public int $quantity)
    {
        $this->orderLineId = trim($orderLineId);
        if ($this->orderLineId === '' || $quantity < 1) {
            throw new \InvalidArgumentException('A return line requires an order line reference and a positive quantity.');
        }
    }
}
