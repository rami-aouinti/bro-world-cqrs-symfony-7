<?php
declare(strict_types=1);
namespace App\Payment\Application;

use App\Payment\Messaging\{PaymentEvent,EventValidator};
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class PaymentOutboxRelay
{
    public function __construct(private Connection $db, private SenderInterface $sender) {}
    public function pending(): int
    {
        return (int)$this->db->fetchOne('SELECT COUNT(*) FROM payment_outbox WHERE published_at IS NULL');
    }
    public function publishOne(): bool
    {
        return $this->db->transactional(function (): bool {
            $row = $this->db->fetchAssociative('SELECT * FROM payment_outbox WHERE published_at IS NULL ORDER BY created_at,event_id LIMIT 1 FOR UPDATE');
            if (!$row) return false;
            $payload = json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
            $payload['aggregate_version'] ??= 1;
            EventValidator::validate($payload);
            if ($row['event_type'] !== 'payment.'.$payload['status'].'.v1' || $row['event_id'] !== $payload['event_id']) {
                throw new \UnexpectedValueException('Outbox envelope mismatch');
            }
            $this->sender->send(new Envelope(new PaymentEvent($payload),[new AmqpStamp($row['event_type'], AMQP_NOPARAM, ['delivery_mode'=>2,'message_id'=>$row['event_id']])]));
            $this->db->executeStatement('UPDATE payment_outbox SET published_at=UTC_TIMESTAMP() WHERE event_id=?',[$row['event_id']]);
            return true;
        });
    }
}
