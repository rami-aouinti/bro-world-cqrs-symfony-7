<?php

declare(strict_types=1);

namespace App\Inventory\Domain\Event;

use Broadway\Serializer\Serializable;
final readonly class StockReceived implements Serializable
{
    public function __construct(public string $id, public int $quantity) {}
    public function serialize(): array { return ['id' => $this->id, 'quantity' => $this->quantity]; }
    public static function deserialize(array $data): self { return new self($data['id'], $data['quantity']); }
}
