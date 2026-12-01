<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use Broadway\Serializer\Serializable;

final readonly class ProductCreated implements Serializable
{
    public function __construct(public string $id, public string $name, public int $cents, public string $currency) {}

    public function serialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'schema_version' => 2, 'price' => ['cents' => $this->cents, 'currency' => $this->currency]];
    }

    public static function deserialize(array $data): self
    {
        $data = ProductPayloadUpcaster::price($data);
        return new self($data['id'], $data['name'], $data['price']['cents'], $data['price']['currency']);
    }
}
