<?php
declare(strict_types=1);

namespace App\Commerce\Shipping\Messaging;

final readonly class ShipmentEventReceived
{
    public function __construct(public string $eventId)
    {
    }
}
