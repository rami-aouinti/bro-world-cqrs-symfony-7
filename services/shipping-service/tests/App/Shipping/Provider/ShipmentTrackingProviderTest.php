<?php
declare(strict_types=1);
namespace Tests\App\Shipping\Provider;
use App\Shipping\Provider\DhlShipmentTrackingProvider;
use App\Shipping\Provider\ShipmentTrackingProviderRegistry;
use PHPUnit\Framework\TestCase;
final class ShipmentTrackingProviderTest extends TestCase
{
    public function testDhlTrackingUrlEncodesTrackingNumber():void {
        self::assertSame('https://www.dhl.com/global-en/home/tracking.html?tracking-id=ABC%20123',(new DhlShipmentTrackingProvider())->trackingUrl('ABC 123'));
    }
    public function testRegistryReturnsNullForUnknownCarrier():void {
        self::assertNull((new ShipmentTrackingProviderRegistry([new DhlShipmentTrackingProvider()]))->trackingUrl('Unknown','123'));
    }
}
