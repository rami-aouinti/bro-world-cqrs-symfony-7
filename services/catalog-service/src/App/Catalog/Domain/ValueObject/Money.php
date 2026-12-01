<?php

declare(strict_types=1);

namespace App\Catalog\Domain\ValueObject;

final readonly class Money
{
    public function __construct(public int $cents, public string $currency)
    {
        if ($cents <= 0 || !in_array($currency, ['EUR', 'USD', 'GBP'], true)) {
            throw new \InvalidArgumentException('Positive price and supported currency required.');
        }
    }
}
