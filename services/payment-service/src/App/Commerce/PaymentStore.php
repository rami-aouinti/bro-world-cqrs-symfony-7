<?php
declare(strict_types=1);

namespace App\Commerce;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class PaymentStore
{
    public function __construct(private Connection $db) {}

    public function record(string $id, array $data): array
    {
        $payment = PaymentRequest::fromArray($id, $data);

        return $this->db->transactional(function () use ($payment): array {
            $this->db->executeStatement(
                'INSERT INTO shop_payments(order_id,owner_hash,cents,currency,status,created_at)
                 VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE order_id=order_id',
                [$payment->orderId, $payment->ownerHash, $payment->cents, $payment->currency, $payment->status()]
            );
            $row = $this->db->fetchAssociative(
                'SELECT * FROM shop_payments WHERE order_id=? FOR UPDATE', [$payment->orderId]
            );
            if (!$row || !$payment->matches($row)) {
                throw new \DomainException('Payment conflict');
            }

            // Stable event ID: retries cannot generate a second authorization event.
            $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'payment:'.$payment->orderId.':decision:v1')->toString();
            $payload = json_encode([
                'event_id' => $eventId,
                'order_id' => $payment->orderId,
                'cents' => $payment->cents,
                'currency' => $payment->currency,
                'status' => $payment->status(),
                'occurred_at' => str_replace(' ', 'T', $row['created_at']).'Z',
                'version' => 1,
            ], JSON_THROW_ON_ERROR);
            $this->db->executeStatement(
                'INSERT INTO payment_outbox(event_id,order_id,event_type,payload,created_at)
                 VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=event_id',
                [$eventId, $payment->orderId, 'payment.'.$payment->status().'.v1', $payload]
            );

            return $row;
        });
    }
}
