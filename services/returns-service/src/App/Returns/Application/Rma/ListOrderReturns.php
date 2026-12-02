<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Shared\Application\Query\QueryInterface;

final readonly class ListOrderReturns implements QueryInterface
{
    public const PAGE_SIZE = 25;

    public function __construct(public string $orderId, public string $ownerHash, public int $offset)
    {
        if ($offset < 0 || $offset > 100000) {
            throw new \InvalidArgumentException('Invalid pagination.');
        }
    }
}
