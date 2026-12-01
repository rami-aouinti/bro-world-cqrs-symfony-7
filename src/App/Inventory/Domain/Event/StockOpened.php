<?php

declare(strict_types=1);

namespace App\Inventory\Domain\Event;

use Broadway\Serializer\Serializable;
final readonly class StockOpened implements Serializable
{
    public function __construct(public string $id, public string $productId) {}
    public function serialize(): array { return ['id' => $this->id, 'productId' => $this->productId]; }
    public static function deserialize(array $data): self { return new self($data['id'], $data['productId']); }
}
