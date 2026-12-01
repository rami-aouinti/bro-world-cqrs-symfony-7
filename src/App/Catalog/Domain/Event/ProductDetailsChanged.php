<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use Broadway\Serializer\Serializable;

final readonly class ProductDetailsChanged implements Serializable
{
    public function __construct(public string $id, public string $sku, public string $description) {}
    public function serialize(): array
    {
        return ['id' => $this->id, 'sku' => $this->sku, 'description' => $this->description, 'schema_version' => 1];
    }
    public static function deserialize(array $data): self
    {
        if (($data['schema_version'] ?? 1) !== 1) { throw new \InvalidArgumentException('Unknown details event version.'); }
        return new self($data['id'], $data['sku'], $data['description']);
    }
}
