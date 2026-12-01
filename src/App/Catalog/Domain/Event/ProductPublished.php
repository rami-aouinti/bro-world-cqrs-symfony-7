<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use Broadway\Serializer\Serializable;

final readonly class ProductPublished implements Serializable
{
    public function __construct(public string $id) {}

    public function serialize(): array
    {
        return ['id' => $this->id];
    }

    public static function deserialize(array $data): self
    {
        return new self($data['id']);
    }
}
