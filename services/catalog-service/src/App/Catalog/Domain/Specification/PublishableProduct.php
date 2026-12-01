<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Specification;

use App\Catalog\Domain\ValueObject\ProductStatus;
use App\Catalog\Domain\Exception\ProductStateConflict;

final class PublishableProduct
{
    public function assertSatisfied(ProductStatus $status, ?string $sku, ?string $description, bool $legacy): void
    {
        if ($status !== ProductStatus::Draft) {
            throw new ProductStateConflict('Only draft products can be published.');
        }
        if (!$legacy && ($sku === null || $description === null)) {
            throw new ProductStateConflict('A SKU and description are required before publication.');
        }
    }
}
