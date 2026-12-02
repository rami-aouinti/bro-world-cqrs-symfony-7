<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Messaging;

use App\Shared\Contract\Billing\InvoiceDocumentReady;
use App\Shared\Contract\Billing\InvoiceIssued;
use App\Shared\Contract\Billing\InvoiceEmailRequested;
use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class BillingOutboxRelay
{
    public function __construct(
        private Connection $db,
        private SenderInterface $sender,
        private LoggerInterface $logger,
    ) {
    }

    public function publishOne(): bool
    {
        return $this->db->transactional(function (): bool {
            $row = $this->db->fetchAssociative(
                'SELECT invoice_id, event_type, event_key, payload
                 FROM billing_invoice_outbox
                 WHERE published_at IS NULL
                   AND (retry_after IS NULL OR retry_after <= UTC_TIMESTAMP(6))
                 ORDER BY occurred_at, invoice_id, event_type, event_key
                 LIMIT 1 FOR UPDATE SKIP LOCKED',
            );
            if ($row === false) {
                return false;
            }

            $invoiceId = (string) $row['invoice_id'];
            $type = (string) $row['event_type'];
            $key = (string) $row['event_key'];
            $identity = $key === '' ? $invoiceId : $invoiceId.':'.$key;
            $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'urn:bro-world:billing:'.$type.':'.$identity)->toString();

            try {
                $payload = json_decode((string) $row['payload'], true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($payload)) {
                    throw new \UnexpectedValueException('Invalid billing event payload');
                }
                $message = match ($type) {
                    CommerceReported::INVOICE, CommerceReported::CREDIT => new CommerceReported(
                        $type, $type === CommerceReported::INVOICE ? $invoiceId : $eventId,
                        $this->field($payload, 'occurred_at'), $this->field($payload, 'currency'),
                        $payload['amount_minor'] ?? null,
                    ),
                    InvoiceIssued::ROUTING_KEY => new InvoiceIssued(
                        $eventId, $invoiceId, $this->field($payload, 'order_id'),
                        $this->field($payload, 'invoice_number'), $this->field($payload, 'issued_at'),
                    ),
                    InvoiceDocumentReady::ROUTING_KEY => new InvoiceDocumentReady(
                        $eventId, $invoiceId, $this->field($payload, 'order_id'),
                        $this->field($payload, 'invoice_number'), $this->field($payload, 'ready_at'),
                    ),
                    InvoiceEmailRequested::ROUTING_KEY => new InvoiceEmailRequested(
                        $eventId, $this->field($payload, 'invoice_number'), $this->field($payload, 'recipient'),
                        $invoiceId, (string) $this->db->fetchOne('SELECT sha256 FROM billing_invoice_documents WHERE invoice_id = ?', [$invoiceId]),
                        ($payload['payment_confirmed'] ?? false) === true,
                    ),
                    default => throw new \UnexpectedValueException('Unsupported billing event type'),
                };
                $this->sender->send(new Envelope($message, [
                    new AmqpStamp($type, AMQP_NOPARAM, ['delivery_mode' => 2, 'message_id' => $eventId]),
                ]));
            } catch (TransportException | \JsonException | \UnexpectedValueException | \TypeError $exception) {
                $this->db->executeStatement(
                    'UPDATE billing_invoice_outbox SET retry_after = UTC_TIMESTAMP(6) + INTERVAL 30 SECOND
                     WHERE invoice_id = ? AND event_type = ? AND event_key = ?',
                    [$invoiceId, $type, $key],
                );
                $this->logger->warning('Billing outbox publish deferred', [
                    'event_id' => $eventId,
                    'event_type' => $type,
                    'error_type' => $exception::class,
                ]);

                return true;
            }

            $this->db->executeStatement(
                'UPDATE billing_invoice_outbox
                 SET published_at = UTC_TIMESTAMP(6), retry_after = NULL,
                     payload = IF(event_type = ?, JSON_REMOVE(payload, \'$.recipient\'), payload)
                 WHERE invoice_id = ? AND event_type = ? AND event_key = ?',
                [InvoiceEmailRequested::ROUTING_KEY, $invoiceId, $type, $key],
            );

            return true;
        });
    }

    /** @param array<mixed> $payload */
    private function field(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException('Invalid billing event payload');
        }

        return $value;
    }
}
