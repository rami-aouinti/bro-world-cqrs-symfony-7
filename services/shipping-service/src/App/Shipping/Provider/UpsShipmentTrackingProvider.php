<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final class UpsShipmentTrackingProvider extends AbstractShipmentTrackingProvider { protected function carrierNames(): array { return ['UPS']; } protected function trackingBaseUrl(): string { return 'https://www.ups.com/track?tracknum='; } }
