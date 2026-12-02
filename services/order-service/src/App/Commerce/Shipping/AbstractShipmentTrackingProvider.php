<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

abstract readonly class AbstractShipmentTrackingProvider implements ShipmentTrackingProviderInterface
{
    public function __construct(private string $baseUrl) {}

    abstract protected function carrierNames(): array;

    public function supports(string $carrier): bool
    {
        return in_array(mb_strtolower(trim($carrier)), $this->carrierNames(), true);
    }

    public function trackingUrl(string $trackingNumber): ?string
    {
        $trackingNumber = trim($trackingNumber);

        return $trackingNumber === '' ? null : $this->baseUrl . rawurlencode($trackingNumber);
    }
}
