<?php

declare(strict_types=1);

namespace App\Inventory\Application\Command;

use App\Shared\Application\Command\CommandInterface;

final readonly class StockCommand implements CommandInterface
{
    public function __construct(public string $productId, public string $action, public ?int $quantity = null, public ?string $reservationId = null) {}
}
