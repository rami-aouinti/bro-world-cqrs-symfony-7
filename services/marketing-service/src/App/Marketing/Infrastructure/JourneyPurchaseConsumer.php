<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use App\Marketing\Domain\JourneyPurchase;
use App\Shared\Contract\Commerce\CustomerPurchaseRecorded;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'journey_purchases')]
final readonly class JourneyPurchaseConsumer
{
    public function __construct(private Connection $db)
    {
    }

    public function __invoke(CustomerPurchaseRecorded $event): void
    {
        try {
            $purchase = JourneyPurchase::fromEvent($event);
        } catch (\InvalidArgumentException $error) {
            throw new UnrecoverableMessageHandlingException('Invalid journey purchase event', 0, $error);
        }

        $this->db->transactional(function () use ($purchase): void {
            $this->db->executeStatement(
                'INSERT INTO marketing_journey_purchase_inbox (order_id, payload_hash, paid_at, received_at) VALUES (?, ?, ?, UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE order_id=order_id',
                [$purchase->orderId, $purchase->fingerprint, $purchase->paidAt]
            );
            $stored = $this->db->fetchOne(
                'SELECT payload_hash FROM marketing_journey_purchase_inbox WHERE order_id=? FOR UPDATE',
                [$purchase->orderId]
            );
            if (!is_string($stored) || !hash_equals($stored, $purchase->fingerprint)) {
                throw new UnrecoverableMessageHandlingException('Conflicting journey purchase event');
            }
        });
    }
}
