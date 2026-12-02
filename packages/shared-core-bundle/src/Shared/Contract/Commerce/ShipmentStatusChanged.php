<?php
declare(strict_types=1);
namespace App\Shared\Contract\Commerce;
/** Versioned cross-service notification that the Shipping context applied a lifecycle transition. */
final readonly class ShipmentStatusChanged
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $status,
        public ?string $carrier,
        public ?string $trackingNumber,
        public string $occurredAt,
        public ?string $shippedAt,
        public ?string $deliveredAt,
    ) {}
}
