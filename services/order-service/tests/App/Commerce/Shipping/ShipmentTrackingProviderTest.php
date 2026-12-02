<?php
declare(strict_types=1);

namespace Tests\App\Commerce\Shipping;

use App\Commerce\Shipping\DhlShipmentTrackingProvider;
use App\Commerce\Shipping\DpdShipmentTrackingProvider;
use App\Commerce\Shipping\GlsShipmentTrackingProvider;
use App\Commerce\Shipping\HermesShipmentTrackingProvider;
use App\Commerce\Shipping\ShipmentTrackingProviderRegistry;
use App\Commerce\Shipping\UpsShipmentTrackingProvider;
use PHPUnit\Framework\TestCase;

final class ShipmentTrackingProviderTest extends TestCase
{
    public function testSupportedCarriersBuildEncodedTrackingUrls(): void
    {
        $providers = [
            new DhlShipmentTrackingProvider(),
            new DpdShipmentTrackingProvider(),
            new UpsShipmentTrackingProvider(),
            new GlsShipmentTrackingProvider(),
            new HermesShipmentTrackingProvider(),
        ];

        $registry = new ShipmentTrackingProviderRegistry($providers);

        self::assertSame(
            'https://www.dhl.de/de/privatkunden/dhl-sendungsverfolgung.html?piececode=ABC%20123',
            $registry->trackingUrl('DHL', 'ABC 123')
        );
        self::assertSame(
            'https://tracking.dpd.de/status/de_DE/parcel/ABC123',
            $registry->trackingUrl('DPD', 'ABC123')
        );
        self::assertSame(
            'https://www.ups.com/track?tracknum=1Z%2F123',
            $registry->trackingUrl('UPS', '1Z/123')
        );
        self::assertSame(
            'https://gls-group.com/DE/de/paketverfolgung?match=123456',
            $registry->trackingUrl('GLS', '123456')
        );
        self::assertSame(
            'https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#/H123',
            $registry->trackingUrl('Hermes', 'H123')
        );
    }

    public function testUnknownCarrierAndEmptyTrackingNumberReturnNull(): void
    {
        $registry = new ShipmentTrackingProviderRegistry([
            new DhlShipmentTrackingProvider(),
            new DpdShipmentTrackingProvider(),
            new UpsShipmentTrackingProvider(),
            new GlsShipmentTrackingProvider(),
            new HermesShipmentTrackingProvider(),
        ]);

        self::assertNull($registry->trackingUrl('Unknown carrier', '123'));
        self::assertNull($registry->trackingUrl('DHL', '   '));
        self::assertNull($registry->trackingUrl(null, '123'));
        self::assertNull($registry->trackingUrl('DHL', null));
    }
}
