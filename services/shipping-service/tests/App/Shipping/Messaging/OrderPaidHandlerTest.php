<?php
declare(strict_types=1);
namespace Tests\App\Shipping\Messaging;
use App\Shared\Contract\Commerce\OrderPaid;
use App\Shipping\Messaging\OrderPaidHandler;
use App\Shipping\Application\ShipmentIntegrationOutbox;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
final class OrderPaidHandlerTest extends TestCase
{
    public function testPaidOrderCreatesOnePreparingShipmentAndRearmsDeferredEvents():void
    {
        $orderId='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';
        $address=['name'=>'Rami','address'=>'Main Street 1','city'=>'Köln','postalCode'=>'50667','country'=>'DE'];
        $db=$this->createMock(Connection::class);
        $db->expects($this->once())->method('transactional')->willReturnCallback(static fn(callable $operation):mixed=>$operation());
        $calls=0;
        $db->expects($this->exactly(4))->method('executeStatement')->willReturnCallback(function(string $sql,array $params=[])use(&$calls,$orderId,$address):int {
            ++$calls;
            if($calls===1) {
                self::assertStringContainsString('INSERT INTO shipments',$sql);
                self::assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId)->toString(),$params[0]);
                self::assertSame($orderId,$params[1]);
                self::assertSame($address,json_decode($params[2],true,512,JSON_THROW_ON_ERROR));
                self::assertSame('2026-12-02 01:00:00.000000',$params[3]);
            } elseif($calls===2) {
                self::assertStringContainsString('INSERT INTO shipment_events',$sql);
                self::assertStringContainsString("VALUES(?,?,'order',?,'shipment.preparing'",$sql);
                self::assertSame('order-paid:'.$orderId,$params[2]);
                self::assertSame('2026-12-02 01:00:00.000000',$params[3]);
                self::assertStringContainsString("'applied'",$sql);
            } elseif($calls===3) {
                self::assertStringContainsString('INSERT INTO shipment_integration_outbox',$sql);
                self::assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId.':preparing')->toString(),$params[0]);
            } else {
                self::assertStringContainsString("processing_status='deferred'",$sql);
                self::assertSame($orderId,$params[0]);
            }
            return 1;
        });
        $handler=new OrderPaidHandler($db,new ShipmentIntegrationOutbox($db));
        $handler(new OrderPaid($orderId,$address,'2026-12-02T01:00:00.000000+00:00'));
        self::assertSame(4,$calls);
    }
    public function testInvalidOrderIdIsRejectedBeforeDatabaseAccess():void
    {
        $db=$this->createMock(Connection::class);
        $db->expects($this->never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new OrderPaidHandler($db,new ShipmentIntegrationOutbox($db)))(new OrderPaid('invalid',[],'2026-12-02T01:00:00Z'));
    }
}
