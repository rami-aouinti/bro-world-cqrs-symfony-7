<?php
declare(strict_types=1);
namespace App\Shipping\Application;
use App\Shipping\Messaging\ShipmentEventReceived;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
final readonly class ShipmentOutboxRelay
{
    public function __construct(private Connection $db, private SenderInterface $sender) {}
    public function pending(): int { return (int) $this->db->fetchOne('SELECT COUNT(*) FROM shipment_outbox WHERE published_at IS NULL'); }
    public function publishOne(): bool {
        $id = null;
        try {
            return $this->db->transactional(function () use (&$id): bool {
                $row = $this->db->fetchAssociative('SELECT event_id FROM shipment_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE');
                if (!$row) return false;
                $id = (string) $row['event_id'];
                $this->sender->send(new Envelope(new ShipmentEventReceived($id), [new AmqpStamp('shipping.shipment.received.v1', AMQP_NOPARAM, ['delivery_mode'=>2,'message_id'=>$id])]));
                $this->db->executeStatement('UPDATE shipment_outbox SET published_at=UTC_TIMESTAMP(6),attempts=attempts+1,last_error=NULL WHERE event_id=?', [$id]);
                return true;
            });
        } catch (\Throwable $e) {
            if ($id !== null) { try { $this->db->executeStatement('UPDATE shipment_outbox SET attempts=attempts+1,last_error=? WHERE event_id=? AND published_at IS NULL', [substr($e->getMessage(),0,255),$id]); } catch (\Throwable) {} }
            throw $e;
        }
    }
}
