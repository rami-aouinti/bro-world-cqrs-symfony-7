<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ChangeProductPrice;

use App\Shared\Application\Command\CommandInterface;

final readonly class ChangeProductPriceCommand implements CommandInterface
{
    public function __construct(public string $id, public int $cents, public string $currency) {}
}
