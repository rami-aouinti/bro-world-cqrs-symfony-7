<?php
declare(strict_types=1);
namespace Tests\App\Commerce\Shipping\Messaging;
use App\Commerce\Shipping\Messaging\ShipmentStatusChangedHandler;
use App\Shared\Contract\Commerce\ShipmentStatusChanged;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
final class ShipmentStatusChangedHandlerTest extends TestCase
{
    public function testInvalidIntegrationEventIsRejectedBeforeDatabaseAccess():void {
        $db=$this->createMock(Connection::class);
        $db->expects($this->never())->method('transactional');
        $this->expectException(UnrecoverableMessageHandlingException::class);
        (new ShipmentStatusChangedHandler($db))(new ShipmentStatusChanged('invalid','8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10','preparing',null,null,'2026-12-02T01:00:00Z',null,null));
    }
    public function testDeliveredEventUpdatesPaidOrderInsideTransaction():void {
        $db=$this->createMock(Connection::class);
        $orderId='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';
        $eventId='8d56e328-b00e-5b1b-a5db-2dba7a92347c';
        $db->expects($this->once())->method('transactional')->willReturnCallback(static fn($callback)=>$callback());
        $db->expects($this->exactly(2))->method('fetchAssociative')->willReturnOnConsecutiveCalls(false,[
            'id'=>$orderId,'status'=>'paid','shipment_status'=>'shipped','carrier'=>'DHL',
            'tracking_number'=>'FX123','shipped_at'=>'2026-12-02 01:00:00.000000','delivered_at'=>null,
        ]);
        $db->expects($this->once())->method('update')->with('shop_orders',[
            'shipment_status'=>'delivered','carrier'=>'DHL','tracking_number'=>'FX123',
            'shipped_at'=>'2026-12-02 01:00:00.000000','delivered_at'=>'2026-12-02 02:00:00.000000',
        ],['id'=>$orderId])->willReturn(1);
        $db->expects($this->exactly(2))->method('insert')->willReturnCallback(
            function($table,$data)use($orderId,$eventId){
                if($table==='order_shipment_history'){
                    self::assertSame($orderId,$data['order_id']);
                    self::assertSame('delivered',$data['to_status']);
                }else{
                    self::assertSame('order_shipment_projection_inbox',$table);
                    self::assertSame($eventId,$data['event_id']);
                }
                return 1;
            }
        );
        $db->expects($this->once())->method('executeStatement')->willReturn(1);
        (new ShipmentStatusChangedHandler($db))(new ShipmentStatusChanged(
            $eventId,$orderId,'delivered','DHL','FX123','2026-12-02T02:00:00Z',
            '2026-12-02T01:00:00Z','2026-12-02T02:00:00Z'
        ));
    }
}
