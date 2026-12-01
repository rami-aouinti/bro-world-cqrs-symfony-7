<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use Broadway\Serializer\Serializable;

final readonly class ProductPriceChanged implements Serializable
{
    public function __construct(public string $id, public int $cents, public string $currency) {}

    public function serialize(): array
    {
        return ['id' => $this->id, 'schema_version' => 2, 'price' => ['cents' => $this->cents, 'currency' => $this->currency]];
    }

    public static function deserialize(array $data): self
    {
        $data = ProductPayloadUpcaster::price($data);
        return new self($data['id'], $data['price']['cents'], $data['price']['currency']);
    }
}
