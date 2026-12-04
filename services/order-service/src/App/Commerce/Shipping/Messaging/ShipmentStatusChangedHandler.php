<?php
declare(strict_types=1);
namespace App\Commerce\Shipping\Messaging;
use App\Shared\Contract\Commerce\ShipmentStatusChanged;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'shipment_status_events')]
final readonly class ShipmentStatusChangedHandler
{
    public function __construct(private Connection $db) {}
    public function __invoke(ShipmentStatusChanged $event):void {
        if(!Uuid::isValid($event->eventId)||!Uuid::isValid($event->orderId)||!in_array($event->status,['preparing','shipped','delivered'],true)) {
            throw new UnrecoverableMessageHandlingException('Invalid shipment status integration event');
        }
        try {
            $occurredAt=(new \DateTimeImmutable($event->occurredAt))->setTimezone(new \DateTimeZone('UTC'));
            $shippedAt=$event->shippedAt!==null?(new \DateTimeImmutable($event->shippedAt,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC')):null;
            $deliveredAt=$event->deliveredAt!==null?(new \DateTimeImmutable($event->deliveredAt,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC')):null;
        } catch(\Throwable) {
            throw new UnrecoverableMessageHandlingException('Invalid shipment event timestamp');
        }
        if(($event->carrier!==null&&mb_strlen($event->carrier)>80)||($event->trackingNumber!==null&&mb_strlen($event->trackingNumber)>120)) {
            throw new UnrecoverableMessageHandlingException('Invalid shipment carrier metadata');
        }
        $orderId=strtolower($event->orderId);
        $eventId=strtolower($event->eventId);
        $payload=['event_id'=>$eventId,'order_id'=>$orderId,'status'=>$event->status,'carrier'=>$event->carrier,'tracking_number'=>$event->trackingNumber,'occurred_at'=>$occurredAt->format('Y-m-d\TH:i:s.uP'),'shipped_at'=>$shippedAt?->format('Y-m-d\TH:i:s.uP'),'delivered_at'=>$deliveredAt?->format('Y-m-d\TH:i:s.uP')];
        $json=json_encode($payload,JSON_THROW_ON_ERROR);
        $hash=hash('sha256',$json);
        $this->db->transactional(function()use($event,$orderId,$eventId,$occurredAt,$shippedAt,$deliveredAt,$json,$hash):void {
            $seen=$this->db->fetchAssociative('SELECT payload_hash FROM order_shipment_projection_inbox WHERE event_id=? FOR UPDATE',[$eventId]);
            if($seen) {
                if(!hash_equals((string)$seen['payload_hash'],$hash)) throw new UnrecoverableMessageHandlingException('Conflicting shipment integration event identifier');
                return;
            }
            $order=$this->db->fetchAssociative('SELECT id,status,shipment_status,carrier,tracking_number,shipped_at,delivered_at FROM shop_orders WHERE id=? FOR UPDATE',[$orderId]);
            if(!$order||$order['status']!=='paid') throw new UnrecoverableMessageHandlingException('Shipment event references an order that is not paid');
            $rank=['preparing'=>1,'shipped'=>2,'delivered'=>3];
            $current=$order['shipment_status'];
            $currentRank=$current!==null?($rank[$current]??0):0;
            $nextRank=$rank[$event->status];
            $metadataLocked=in_array($current,['shipped','delivered'],true);
            if($nextRank>=$currentRank&&!($metadataLocked&&($event->carrier!==$order['carrier']||$event->trackingNumber!==$order['tracking_number']))) {
                $fields=['shipment_status'=>$event->status,'carrier'=>$event->carrier??$order['carrier'],'tracking_number'=>$event->trackingNumber??$order['tracking_number']];
                if($shippedAt!==null)$fields['shipped_at']=$shippedAt->format('Y-m-d H:i:s.u');
                if($deliveredAt!==null)$fields['delivered_at']=$deliveredAt->format('Y-m-d H:i:s.u');
                $this->db->update('shop_orders',$fields,['id'=>$orderId]);
                if($current!==$event->status) {
                    $this->db->insert('order_shipment_history',[
                        'order_id'=>$orderId,'from_status'=>$current,'to_status'=>$event->status,
                        'carrier'=>$fields['carrier'],'tracking_number'=>$fields['tracking_number'],
                        'actor_id'=>'shipping-service','created_at'=>$occurredAt->format('Y-m-d H:i:s.u'),
                    ]);
                }
            }
            $receivedAt=gmdate('Y-m-d H:i:s.u');
            $this->db->executeStatement(
                "INSERT INTO order_shipment_events(id,order_id,source,external_event_id,event_type,occurred_at,received_at,payload_hash,payload,processing_status,processed_at) VALUES(?,?,'shipping-service',?,'shipment.status_changed',?,?,?,?, 'applied',?)",
                [$eventId,$orderId,$eventId,$occurredAt->format('Y-m-d H:i:s.u'),$receivedAt,$hash,$json,$receivedAt]
            );
            $this->db->insert('order_shipment_projection_inbox',['event_id'=>$eventId,'payload_hash'=>$hash,'processed_at'=>$receivedAt]);
        });
    }
}
