<?php
declare(strict_types=1);
namespace App\Payment\Application;

use App\Payment\Messaging\PaymentOutboxMessage;
use Doctrine\DBAL\Connection;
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
            $this->sender->send(PaymentOutboxMessage::fromRow($row));
            $this->db->executeStatement('UPDATE payment_outbox SET published_at=UTC_TIMESTAMP() WHERE event_id=?',[$row['event_id']]);
            return true;
        });
    }
}
