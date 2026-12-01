<?php

declare(strict_types=1);

namespace App\Catalog\Domain\ValueObject;

final readonly class Sku
{
    public string $value;
    public function __construct(string $value)
    {
        $value = strtoupper(trim($value));
        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,63}$/D', $value)) {
            throw new \InvalidArgumentException('SKU must contain 3 to 64 letters, digits, hyphens or underscores.');
        }
        $this->value = $value;
    }
}
