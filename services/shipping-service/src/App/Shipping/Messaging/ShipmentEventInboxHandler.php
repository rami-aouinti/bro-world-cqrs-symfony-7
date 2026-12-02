<?php
declare(strict_types=1);
namespace App\Shipping\Messaging;
use App\Shipping\Domain\ShipmentTransitionPolicy;
use App\Shipping\Application\ShipmentIntegrationOutbox;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async', fromTransport:'shipment_events')]
final readonly class ShipmentEventInboxHandler
{
    public function __construct(private Connection $db, private ShipmentTransitionPolicy $policy, private ShipmentIntegrationOutbox $integrationOutbox) {}
    public function __invoke(ShipmentEventReceived $message): void {
        if (!Uuid::isValid($message->eventId)) throw new UnrecoverableMessageHandlingException('Invalid shipment event identifier');
        $this->db->transactional(function () use ($message): void {
            $event=$this->db->fetchAssociative('SELECT * FROM shipment_events WHERE id=? FOR UPDATE',[strtolower($message->eventId)]);
            if(!$event || !in_array($event['processing_status'],['pending','deferred'],true)) return;
            $shipment=$this->db->fetchAssociative('SELECT * FROM shipments WHERE order_id=? FOR UPDATE',[$event['order_id']]);
            if(!$shipment) { $this->defer($event['id'],'Waiting for shipment creation'); return; }
            $payload=json_decode((string)$event['payload'],true,512,JSON_THROW_ON_ERROR);
            $state=match($event['event_type']) {'shipment.preparing'=>'preparing','shipment.shipped'=>'shipped','shipment.delivered'=>'delivered',default=>null};
            if($state===null) { $this->finish($event['id'],'ignored','Unsupported shipment event type'); return; }
            $decision=$this->policy->evaluate($shipment['status']?:null,$state);
            if($decision===ShipmentTransitionPolicy::DEFER) { $this->defer($event['id'],'Waiting for preceding shipment transition'); return; }
            if($decision===ShipmentTransitionPolicy::IGNORE) { $this->finish($event['id'],'ignored','Invalid or regressive shipment transition'); return; }
            $carrier=$payload['carrier']??$shipment['carrier']; $tracking=$payload['tracking_number']??$shipment['tracking_number'];
            if($state==='shipped'&&(!$carrier||!$tracking)) { $this->finish($event['id'],'ignored','Carrier and tracking number are required'); return; }
            if(in_array($shipment['status'],['shipped','delivered'],true)&&($carrier!==$shipment['carrier']||$tracking!==$shipment['tracking_number'])) { $this->finish($event['id'],'ignored','Carrier and tracking are immutable after shipment'); return; }
            $occurredAt=new \DateTimeImmutable((string)$event['occurred_at'],new \DateTimeZone('UTC'));
            $at=$occurredAt->format('Y-m-d H:i:s.u');
            $fields=['status'=>$state,'carrier'=>$carrier,'tracking_number'=>$tracking,'updated_at'=>gmdate('Y-m-d H:i:s.u')];
            if($state==='shipped'&&$shipment['status']!=='shipped') $fields['shipped_at']=$at;
            if($state==='delivered'&&$shipment['status']!=='delivered') $fields['delivered_at']=$at;
            $this->db->update('shipments',$fields,['id'=>$shipment['id']]);
            $shippedAt=$fields['shipped_at']??$shipment['shipped_at'];
            $deliveredAt=$fields['delivered_at']??$shipment['delivered_at'];
            $this->integrationOutbox->record(
                (string)$event['id'],
                (string)$event['order_id'],
                $state,
                $carrier,
                $tracking,
                $occurredAt->format('Y-m-d\\TH:i:s.uP'),
                $shippedAt,
                $deliveredAt
            );
            $this->finish($event['id'],'applied',null);
            $this->db->executeStatement("UPDATE shipment_outbox o INNER JOIN shipment_events e ON e.id=o.event_id SET o.published_at=NULL,o.last_error=NULL WHERE e.order_id=? AND e.processing_status='deferred'",[$event['order_id']]);
        });
    }
    private function defer(string $id,string $reason):void { $this->db->update('shipment_events',['processing_status'=>'deferred','processing_error'=>$reason],['id'=>$id]); }
    private function finish(string $id,string $status,?string $error):void { $this->db->update('shipment_events',['processing_status'=>$status,'processing_error'=>$error,'processed_at'=>gmdate('Y-m-d H:i:s.u')],['id'=>$id]); }
}
