<?php
declare(strict_types=1);
namespace Tests\App\Shipping\Application;
use App\Shipping\Application\ShipmentIntegrationOutbox;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
final class ShipmentIntegrationOutboxTest extends TestCase
{
    public function testOutboxPersistsVersionedSnapshotAndStableIdempotencyKey():void {
        $db=$this->createMock(Connection::class);
        $db->expects($this->once())->method('executeStatement')->willReturnCallback(function(string $sql,array $params=[]):int {
            self::assertStringContainsString('INSERT INTO shipment_integration_outbox',$sql);
            self::assertSame('event-123',$params[0]);
            $payload=json_decode($params[1],true,512,JSON_THROW_ON_ERROR);
            self::assertSame('order-123',$payload['order_id']);
            self::assertSame('shipped',$payload['status']);
            self::assertSame('DHL',$payload['carrier']);
            self::assertSame('TRACK-1',$payload['tracking_number']);
            self::assertSame(hash('sha256',$params[1]),$params[2]);
            return 1;
        });
        (new ShipmentIntegrationOutbox($db))->record('event-123','order-123','shipped','DHL','TRACK-1','2026-12-02T01:00:00.000000+00:00','2026-12-02 01:00:00.000000',null);
    }
}
