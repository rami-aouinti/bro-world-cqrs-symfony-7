<?php

declare(strict_types=1);

namespace App\Catalog\Domain\ValueObject;

final readonly class ProductDescription
{
    public string $value;
    public function __construct(string $value)
    {
        $value = trim($value);
        if ($value === '' || strlen($value) > 4000) {
            throw new \InvalidArgumentException('Description must contain 1 to 4000 bytes.');
        }
        $this->value = $value;
    }
}
