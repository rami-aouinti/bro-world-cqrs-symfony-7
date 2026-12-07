<?php
declare(strict_types=1);

namespace App\Commerce\Shipping\Application;

use App\Commerce\Shipping\Messaging\ShipmentEventReceived;
use Doctrine\DBAL\Connection;
use BroWorld\Core\Tracing\OutboxTrace;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class ShipmentOutboxRelay
{
    public function __construct(
        private Connection $db,
        private SenderInterface $sender,
        private ?LoggerInterface $logger = null,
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
        $attemptedEventId = null;
        $start = hrtime(true);
        $success = false;

        try {
            $success = $this->db->transactional(function () use (&$attemptedEventId): bool {
                $row = $this->db->fetchAssociative(
                    'SELECT event_id
                     FROM order_shipment_outbox
                     WHERE published_at IS NULL
                     ORDER BY created_at, event_id
                     LIMIT 1
                     FOR UPDATE'
                );

                if (!$row) {
                    return false;
                }

                $eventId = (string) $row['event_id'];
                $attemptedEventId = $eventId;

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
            return $success;
        } catch (\Throwable $exception) {
            if ($attemptedEventId !== null) {
                try {
                    $this->db->executeStatement(
                        'UPDATE order_shipment_outbox
                         SET attempts = attempts + 1, last_error = ?
                         WHERE event_id = ? AND published_at IS NULL',
                        [substr($exception->getMessage(), 0, 255), $attemptedEventId]
                    );
                } catch (\Throwable) {
                    // Preserve the transport exception; the pending row remains recoverable.
                }
            }

            throw $exception;
        } finally {
            OutboxTrace::observe($this->logger, $attemptedEventId, 'order.shipment.publish', $start, $success);
        }
    }
}
