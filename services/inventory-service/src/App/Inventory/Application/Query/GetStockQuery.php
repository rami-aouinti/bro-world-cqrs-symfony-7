<?php

declare(strict_types=1);

namespace App\Inventory\Application\Query;

use App\Shared\Application\Query\QueryInterface;
final readonly class GetStockQuery implements QueryInterface
{
    public function __construct(public string $productId) {}
}
