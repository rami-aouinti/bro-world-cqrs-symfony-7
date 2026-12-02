<?php
declare(strict_types=1);
namespace App\Shipping\Messaging;
use App\Shared\Contract\Commerce\OrderPaid;
use App\Shipping\Application\ShipmentIntegrationOutbox;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'order_events')]
final readonly class OrderPaidHandler
{
    public function __construct(private Connection $db,private ShipmentIntegrationOutbox $integrationOutbox) {}
    public function __invoke(OrderPaid $event):void {
        if(!Uuid::isValid($event->orderId)) throw new \InvalidArgumentException('Invalid order identifier in OrderPaid event');
        $address=[];
        foreach(['name','address','city','postalCode','country'] as $field) {
            $value=$event->shippingAddress[$field]??null;
            if(!is_string($value)||trim($value)===''||mb_strlen($value)>200) throw new \InvalidArgumentException('Invalid shipping address in OrderPaid event');
            $address[$field]=trim($value);
        }
        try { $paidAt=(new \DateTimeImmutable($event->paidAt))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'); }
        catch(\Throwable) { throw new \InvalidArgumentException('Invalid OrderPaid timestamp'); }
        $orderId=strtolower($event->orderId);
        $shipmentId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId)->toString();
        $now=gmdate('Y-m-d H:i:s.u');
        $this->db->transactional(function()use($shipmentId,$orderId,$address,$paidAt,$now):void {
            $this->db->executeStatement("INSERT INTO shipments(id,order_id,status,shipping_address,created_at,updated_at) VALUES(?,?,'preparing',?,?,?) ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)",[$shipmentId,$orderId,json_encode($address,JSON_THROW_ON_ERROR),$paidAt,$now]);
            $initialEventId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:shipment:'.$orderId.':preparing')->toString();
            $initialPayload=json_encode(['event_id'=>'order-paid:'.$orderId,'order_id'=>$orderId,'event_type'=>'shipment.preparing','occurred_at'=>(new \DateTimeImmutable($paidAt,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP'),'carrier'=>null,'tracking_number'=>null],JSON_THROW_ON_ERROR);
            $this->db->executeStatement(
                "INSERT INTO shipment_events(id,order_id,source,external_event_id,event_type,occurred_at,received_at,payload_hash,payload,processing_status,processed_at) VALUES(?,?,'order',?,'shipment.preparing',?,?,?,?, 'applied',?) ON DUPLICATE KEY UPDATE external_event_id=VALUES(external_event_id)",
                [$initialEventId,$orderId,'order-paid:'.$orderId,$paidAt,$now,hash('sha256',$initialPayload),$initialPayload,$now]
            );
            $this->integrationOutbox->record($initialEventId,$orderId,'preparing',null,null,(new \DateTimeImmutable($paidAt,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP'),null,null);
            $this->db->executeStatement("UPDATE shipment_outbox o INNER JOIN shipment_events e ON e.id=o.event_id SET o.published_at=NULL,o.last_error=NULL WHERE e.order_id=? AND e.processing_status='deferred'",[$orderId]);
        });
    }
}
