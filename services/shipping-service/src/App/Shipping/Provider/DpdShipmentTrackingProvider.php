<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final class DpdShipmentTrackingProvider extends AbstractShipmentTrackingProvider { protected function carrierNames(): array { return ['DPD']; } protected function trackingBaseUrl(): string { return 'https://www.dpd.com/de/en/receiving/track/?parcelNumber='; } }
