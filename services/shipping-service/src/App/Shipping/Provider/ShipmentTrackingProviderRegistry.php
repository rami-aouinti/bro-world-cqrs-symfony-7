<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final readonly class ShipmentTrackingProviderRegistry
{
    /** @param iterable<ShipmentTrackingProviderInterface> $providers */
    public function __construct(private iterable $providers) {}
    public function trackingUrl(?string $carrier, ?string $trackingNumber): ?string {
        if (!$carrier || !$trackingNumber) return null;
        foreach ($this->providers as $provider) if ($provider->supports($carrier)) return $provider->trackingUrl($trackingNumber);
        return null;
    }
}
