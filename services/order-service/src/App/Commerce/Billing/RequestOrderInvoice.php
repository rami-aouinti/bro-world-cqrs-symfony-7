<?php

declare(strict_types=1);

namespace App\Commerce\Billing;

use App\Shared\Contract\Billing\InvoiceSnapshotPayload;
use App\Shared\Contract\Billing\OrderReadyForInvoicing;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class RequestOrderInvoice
{
    public function __construct(private Connection $db)
    {
    }

    /** @param array<string, mixed> $input */
    public function submit(string $orderId, array $input): bool
    {
        return $this->db->transactional(function () use ($orderId, $input): bool {
            $order = $this->db->fetchAssociative(
                'SELECT owner_hash, currency, cents, status FROM shop_orders WHERE id = ? FOR UPDATE',
                [$orderId],
            );
            if ($order === false) {
                return false;
            }
            if ($order['status'] !== 'paid') {
                throw new \DomainException('Only a paid order can be invoiced');
            }
            $validated = InvoiceSnapshotPayload::fromArray($orderId, array_replace($input, [
                'owner_hash' => (string) $order['owner_hash'],
                'currency' => (string) $order['currency'],
                'expected_gross_minor' => (int) $order['cents'],
            ]));
            $snapshot = [
                'owner_hash' => $validated->ownerHash,
                'currency' => $validated->data['currency'],
                'expected_gross_minor' => $validated->data['gross_minor'],
                'seller' => $validated->data['seller'],
                'buyer' => $validated->data['buyer'],
                'lines' => $validated->data['lines'],
            ];
            $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:order:'.$orderId.':ready-for-invoicing')->toString();
            $existing = $this->db->fetchOne('SELECT payload FROM order_integration_outbox WHERE event_id = ?', [$eventId]);
            if ($existing !== false) {
                $message = json_decode((string) $existing, true, 32, JSON_THROW_ON_ERROR);
                if ($this->canonical($message['snapshot']) !== $this->canonical($snapshot)) {
                    throw new \DomainException('An invoice request already exists with different data');
                }

                return true;
            }

            $this->db->executeStatement(
                'INSERT INTO order_integration_outbox (event_id, event_type, payload, created_at)
                 VALUES (?, ?, ?, UTC_TIMESTAMP(6))',
                [
                    $eventId,
                    OrderReadyForInvoicing::ROUTING_KEY,
                    json_encode(['order_id' => $orderId, 'snapshot' => $snapshot], JSON_THROW_ON_ERROR),
                ],
            );

            return true;
        });
    }

    /** @param array<mixed> $values @return array<mixed> */
    private function canonical(array $values): array
    {
        if (!array_is_list($values)) {
            ksort($values);
        }

        return array_map(fn (mixed $value): mixed => is_array($value) ? $this->canonical($value) : $value, $values);
    }
}
