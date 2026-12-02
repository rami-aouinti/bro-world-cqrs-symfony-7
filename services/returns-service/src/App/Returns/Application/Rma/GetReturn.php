<?php

declare(strict_types=1);

namespace App\Returns\Application\Rma;
use App\Shared\Application\Query\QueryInterface;

final readonly class GetReturn implements QueryInterface
{
    public function __construct(public string $id, public string $ownerHash)
    {
    }
}
