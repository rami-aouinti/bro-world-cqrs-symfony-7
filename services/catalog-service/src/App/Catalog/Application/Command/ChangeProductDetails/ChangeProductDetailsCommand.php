<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ChangeProductDetails;

use App\Shared\Application\Command\CommandInterface;

final readonly class ChangeProductDetailsCommand implements CommandInterface
{
    public function __construct(public string $id, public string $sku, public string $description) {}
}
