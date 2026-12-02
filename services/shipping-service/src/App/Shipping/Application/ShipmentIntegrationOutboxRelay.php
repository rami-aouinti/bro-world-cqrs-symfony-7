<?php
declare(strict_types=1);
namespace App\Shipping\Application;
use App\Shared\Contract\Commerce\ShipmentStatusChanged;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
final readonly class ShipmentIntegrationOutboxRelay
{
    public function __construct(private Connection $db,private SenderInterface $sender) {}
    public function publishOne():bool {
        $eventId=null;
        try {
            return $this->db->transactional(function()use(&$eventId):bool {
                $row=$this->db->fetchAssociative('SELECT event_id,payload FROM shipment_integration_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE');
                if(!$row)return false;
                $eventId=(string)$row['event_id'];
                $p=json_decode((string)$row['payload'],true,32,JSON_THROW_ON_ERROR);
                $message=new ShipmentStatusChanged((string)$p['event_id'],(string)$p['order_id'],(string)$p['status'],$p['carrier']??null,$p['tracking_number']??null,(string)$p['occurred_at'],$p['shipped_at']??null,$p['delivered_at']??null);
                $this->sender->send(new Envelope($message,[new AmqpStamp('shipment.status_changed.v1',AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$eventId])]));
                $this->db->executeStatement('UPDATE shipment_integration_outbox SET published_at=UTC_TIMESTAMP(6),attempts=attempts+1,last_error=NULL WHERE event_id=?',[$eventId]);
                return true;
            });
        } catch(\Throwable $e) {
            if($eventId!==null){try{$this->db->executeStatement('UPDATE shipment_integration_outbox SET attempts=attempts+1,last_error=? WHERE event_id=? AND published_at IS NULL',[substr($e->getMessage(),0,255),$eventId]);}catch(\Throwable){}}
            throw $e;
        }
    }
}
