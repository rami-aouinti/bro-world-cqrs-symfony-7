<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
abstract class AbstractShipmentTrackingProvider implements ShipmentTrackingProviderInterface
{
    abstract protected function carrierNames(): array;
    abstract protected function trackingBaseUrl(): string;
    public function supports(string $carrier): bool { return in_array(mb_strtolower(trim($carrier)), array_map(static fn(string $v): string => mb_strtolower($v), $this->carrierNames()), true); }
    public function trackingUrl(string $trackingNumber): ?string { $trackingNumber = trim($trackingNumber); return $trackingNumber === '' ? null : $this->trackingBaseUrl().rawurlencode($trackingNumber); }
}
