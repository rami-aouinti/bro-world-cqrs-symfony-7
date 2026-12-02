<?php
declare(strict_types=1);

namespace App\Commerce\Shipping\Messaging;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

#[AsMessageHandler(bus: 'messenger.bus.event.async', fromTransport: 'shipment_events')]
final readonly class ShipmentEventInboxHandler
{
    public function __construct(private Connection $db)
    {
    }

    public function __invoke(ShipmentEventReceived $message): void
    {
        if (!Uuid::isValid($message->eventId)) {
            throw new UnrecoverableMessageHandlingException('Invalid shipment event identifier');
        }

        $this->db->transactional(function () use ($message): void {
            $event = $this->db->fetchAssociative(
                'SELECT * FROM order_shipment_events WHERE id = ? FOR UPDATE',
                [strtolower($message->eventId)]
            );

            if (!$event || $event['processing_status'] !== 'pending') {
                return;
            }

            $payload = json_decode((string) $event['payload'], true, 512, JSON_THROW_ON_ERROR);
            $order = $this->db->fetchAssociative(
                'SELECT id,status,shipment_status,carrier,tracking_number,shipped_at,delivered_at
                 FROM shop_orders WHERE id = ? FOR UPDATE',
                [$event['order_id']]
            );

            if (!$order || $order['status'] !== 'paid') {
                $this->finish($event['id'], 'ignored', 'Order not found or not paid');
                return;
            }

            $occurredAt = new \DateTimeImmutable((string) $event['occurred_at'], new \DateTimeZone('UTC'));
            $latest = $this->db->fetchOne(
                "SELECT MAX(occurred_at) FROM order_shipment_events
                 WHERE order_id = ? AND processing_status = 'applied' AND id <> ?",
                [$event['order_id'], $event['id']]
            );
            if ($latest !== false && $latest !== null && $occurredAt <= new \DateTimeImmutable((string) $latest, new \DateTimeZone('UTC'))) {
                $this->finish($event['id'], 'ignored', 'Stale or out-of-order shipment event');
                return;
            }

            $state = match ($event['event_type']) {
                'shipment.preparing' => 'preparing',
                'shipment.shipped' => 'shipped',
                'shipment.delivered' => 'delivered',
                default => null,
            };

            if ($state === null) {
                $this->finish($event['id'], 'ignored', 'Unsupported shipment event type');
                return;
            }

            $current = $order['shipment_status'];
            $allowed = [
                'preparing' => [null, 'preparing'],
                'shipped' => ['preparing', 'shipped'],
                'delivered' => ['shipped', 'delivered'],
            ];
            if (!in_array($current, $allowed[$state], true)) {
                $this->finish($event['id'], 'ignored', 'Invalid shipment state transition');
                return;
            }

            $carrier = isset($payload['carrier']) && $payload['carrier'] !== '' ? $payload['carrier'] : $order['carrier'];
            $tracking = isset($payload['tracking_number']) && $payload['tracking_number'] !== '' ? $payload['tracking_number'] : $order['tracking_number'];
            if ($state === 'shipped' && (!$carrier || !$tracking)) {
                $this->finish($event['id'], 'ignored', 'Carrier and tracking number are required');
                return;
            }
            if (in_array($current, ['shipped', 'delivered'], true)
                && ($carrier !== $order['carrier'] || $tracking !== $order['tracking_number'])) {
                $this->finish($event['id'], 'ignored', 'Carrier and tracking data are immutable after shipment');
                return;
            }
            if ($current === 'delivered' && $state !== 'delivered') {
                $this->finish($event['id'], 'ignored', 'Delivered shipment is immutable');
                return;
            }

            $timestamp = $occurredAt->format('Y-m-d H:i:s');
            $fields = ['shipment_status' => $state, 'carrier' => $carrier, 'tracking_number' => $tracking];
            if ($state === 'shipped' && $current !== 'shipped') {
                $fields['shipped_at'] = $timestamp;
            }
            if ($state === 'delivered' && $current !== 'delivered') {
                $fields['delivered_at'] = $timestamp;
            }

            $metadataChanged = $carrier !== $order['carrier'] || $tracking !== $order['tracking_number'];
            if ($current !== $state || $metadataChanged) {
                $this->db->update('shop_orders', $fields, ['id' => $order['id']]);
            }
            if ($current !== $state) {
                $this->db->insert('order_shipment_history', [
                    'order_id' => $order['id'],
                    'from_status' => $current,
                    'to_status' => $state,
                    'carrier' => $carrier,
                    'tracking_number' => $tracking,
                    'actor_id' => 'provider:' . $event['source'],
                    'created_at' => $timestamp,
                ]);
            }

            $this->finish($event['id'], 'applied', null);
        });
    }

    private function finish(string $eventId, string $status, ?string $error): void
    {
        $this->db->update('order_shipment_events', [
            'processing_status' => $status,
            'processed_at' => gmdate('Y-m-d H:i:s'),
            'processing_error' => $error,
        ], ['id' => $eventId]);
    }
}
