<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

interface ShipmentTrackingProviderInterface
{
    public function supports(string $carrier): bool;

    public function trackingUrl(string $trackingNumber): ?string;
}
