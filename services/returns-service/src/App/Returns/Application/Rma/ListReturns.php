<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;

use App\Returns\Domain\ReturnStatus;
use App\Shared\Application\Query\QueryInterface;

final readonly class ListReturns implements QueryInterface
{
    public function __construct(public ?ReturnStatus $status, public int $limit, public int $offset)
    {
        if ($limit < 1 || $limit > 100 || $offset < 0 || $offset > 100000) {
            throw new \InvalidArgumentException('Invalid pagination.');
        }
    }
}
