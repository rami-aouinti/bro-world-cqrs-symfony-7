<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Enterprise;
use App\Shared\Contract\Enterprise\RecordChanged;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
final readonly class OutboxRelay
{
    public function __construct(private Connection $db,private SenderInterface $sender,private string $service) {}
    public function publishOne():bool
    {
        $eventId=null;
        try {
            return $this->db->transactional(function()use(&$eventId):bool {
                $row=$this->db->fetchAssociative('SELECT * FROM enterprise_outbox WHERE published_at IS NULL AND available_at<=UTC_TIMESTAMP() ORDER BY created_at,event_id LIMIT 1 FOR UPDATE');
                if (!$row) return false;
                $eventId=$row['event_id'];
                $event=new RecordChanged($eventId,$this->service,$row['record_id'],(int)$row['version'],$row['status'],str_replace(' ','T',$row['created_at']).'Z');
                $this->sender->send(new Envelope($event,[new AmqpStamp($event->routingKey(),AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$eventId])]));
                $this->db->executeStatement('UPDATE enterprise_outbox SET published_at=UTC_TIMESTAMP(),attempts=attempts+1,last_error=NULL WHERE event_id=?',[$eventId]);
                return true;
            });
        } catch (\Throwable $e) {
            if ($eventId!==null) {
                try {$this->db->executeStatement("UPDATE enterprise_outbox SET attempts=attempts+1,last_error='Publish failed',available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 60 SECOND) WHERE event_id=? AND published_at IS NULL",[$eventId]);} catch (\Throwable) {}
            }
            throw $e;
        }
    }
}
