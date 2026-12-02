<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final class DhlShipmentTrackingProvider extends AbstractShipmentTrackingProvider { protected function carrierNames(): array { return ['DHL']; } protected function trackingBaseUrl(): string { return 'https://www.dhl.com/global-en/home/tracking.html?tracking-id='; } }
