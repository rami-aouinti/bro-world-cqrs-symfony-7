<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final class GlsShipmentTrackingProvider extends AbstractShipmentTrackingProvider { protected function carrierNames(): array { return ['GLS']; } protected function trackingBaseUrl(): string { return 'https://gls-group.com/DE/en/parcel-tracking?match='; } }
