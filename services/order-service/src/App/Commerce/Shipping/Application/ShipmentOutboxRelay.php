<?php
declare(strict_types=1);

namespace App\Commerce\Shipping\Application;

use App\Commerce\Shipping\Messaging\ShipmentEventReceived;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class ShipmentOutboxRelay
{
    public function __construct(
        private Connection $db,
        private SenderInterface $sender,
    ) {
    }

    public function pending(): int
    {
        return (int) $this->db->fetchOne(
            'SELECT COUNT(*) FROM order_shipment_outbox WHERE published_at IS NULL'
        );
    }

    public function publishOne(): bool
    {
        return $this->db->transactional(function (): bool {
            $row = $this->db->fetchAssociative(
                'SELECT o.event_id
                 FROM order_shipment_outbox o
                 WHERE o.published_at IS NULL
                 ORDER BY o.created_at, o.event_id
                 LIMIT 1
                 FOR UPDATE'
            );

            if (!$row) {
                return false;
            }

            $eventId = (string) $row['event_id'];
            $this->sender->send(new Envelope(
                new ShipmentEventReceived($eventId),
                [new AmqpStamp('shipment.received.v1', AMQP_NOPARAM, [
                    'delivery_mode' => 2,
                    'message_id' => $eventId,
                ])]
            ));

            $this->db->executeStatement(
                'UPDATE order_shipment_outbox
                 SET published_at = UTC_TIMESTAMP(6), attempts = attempts + 1, last_error = NULL
                 WHERE event_id = ?',
                [$eventId]
            );

            return true;
        });
    }
}
