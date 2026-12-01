<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\PublishProduct;

use App\Shared\Application\Command\CommandInterface;

final readonly class PublishProductCommand implements CommandInterface
{
    public function __construct(public string $id) {}
}
