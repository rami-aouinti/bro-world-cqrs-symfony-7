<?php

declare(strict_types=1);

namespace App\Catalog\Application\Command\ArchiveProduct;

use App\Shared\Application\Command\CommandInterface;

final readonly class ArchiveProductCommand implements CommandInterface
{
    public function __construct(public string $id) {}
}
