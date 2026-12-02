<?php
declare(strict_types=1);

namespace App\Commerce;

use Doctrine\DBAL\Connection;
use App\Payment\Provider\FakePaymentProvider;
use Ramsey\Uuid\Uuid;

final readonly class PaymentStore
{
    public function __construct(private Connection $db, private FakePaymentProvider $provider) {}

    public function record(string $id, array $data): array
    {
        $payment = PaymentRequest::fromArray($id, $data);

        $status=$this->provider->authorize($payment);
        return $this->db->transactional(function () use ($payment,$status): array {
            $this->db->executeStatement(
                'INSERT INTO shop_payments(order_id,owner_hash,cents,currency,status,created_at)
                 VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE order_id=order_id',
                [$payment->orderId, $payment->ownerHash, $payment->cents, $payment->currency, $status]
            );
            $row = $this->db->fetchAssociative(
                'SELECT * FROM shop_payments WHERE order_id=? FOR UPDATE', [$payment->orderId]
            );
            $decision = $this->db->fetchOne('SELECT event_type FROM payment_events WHERE order_id=? AND version=1', [$payment->orderId]);
            $original = $row ? array_replace($row, ['status' => $decision ?: $row['status']]) : [];
            if (!$row || !$payment->matches($original)) {
                throw new \DomainException('Payment conflict');
            }

            if (!$decision) {
                $this->db->insert('payment_events', ['order_id'=>$payment->orderId,'version'=>1,'event_type'=>$status,'amount'=>0,'occurred_at'=>$row['created_at']]);
            }

            // Stable event ID: retries cannot generate a second authorization event.
            $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'payment:'.$payment->orderId.':decision:v1')->toString();
            $payload = json_encode([
                'event_id' => $eventId,
                'order_id' => $payment->orderId,
                'cents' => $payment->cents,
                'currency' => $payment->currency,
                'status' => $status,
                'occurred_at' => str_replace(' ', 'T', $row['created_at']).'Z',
                'version' => 1,
            ], JSON_THROW_ON_ERROR);
            $this->db->executeStatement(
                'INSERT INTO payment_outbox(event_id,order_id,event_type,payload,created_at)
                 VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE event_id=event_id',
                [$eventId, $payment->orderId, 'payment.'.$status.'.v1', $payload]
            );

            return $original;
        });
    }
}
