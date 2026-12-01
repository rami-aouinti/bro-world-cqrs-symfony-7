<?php

declare(strict_types=1);

namespace App\Inventory\Domain\Event;

use Broadway\Serializer\Serializable;
final readonly class StockConfirmed implements Serializable
{
    public function __construct(public string $id, public string $reservationId, public int $quantity) {}
    public function serialize(): array { return ['id' => $this->id, 'reservationId' => $this->reservationId, 'quantity' => $this->quantity]; }
    public static function deserialize(array $data): self { return new self($data['id'], $data['reservationId'], $data['quantity']); }
}
