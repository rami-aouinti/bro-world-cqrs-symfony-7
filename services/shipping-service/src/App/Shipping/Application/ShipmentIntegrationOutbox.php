<?php
declare(strict_types=1);
namespace App\Shipping\Application;
use Doctrine\DBAL\Connection;
final readonly class ShipmentIntegrationOutbox
{
    public function __construct(private Connection $db) {}
    public function record(string $eventId,string $orderId,string $status,?string $carrier,?string $trackingNumber,string $occurredAt,?string $shippedAt,?string $deliveredAt):void {
        $normalize=static fn(?string $value):?string=>$value===null?null:(new \\DateTimeImmutable($value,new \\DateTimeZone('UTC')))->setTimezone(new \\DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.uP');
        $payload=['event_id'=>$eventId,'order_id'=>$orderId,'status'=>$status,'carrier'=>$carrier,'tracking_number'=>$trackingNumber,'occurred_at'=>$normalize($occurredAt),'shipped_at'=>$normalize($shippedAt),'delivered_at'=>$normalize($deliveredAt)];
        $json=json_encode($payload,JSON_THROW_ON_ERROR);
        $this->db->executeStatement('INSERT INTO shipment_integration_outbox(event_id,payload,payload_hash,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)',[$eventId,$json,hash('sha256',$json)]);
    }
}
