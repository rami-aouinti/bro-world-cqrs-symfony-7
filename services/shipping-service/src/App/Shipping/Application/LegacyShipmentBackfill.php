<?php
declare(strict_types=1);

namespace App\Shipping\Application;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Ramsey\Uuid\Uuid;

final readonly class LegacyShipmentBackfill
{
    public function __construct(private Connection $db) {}

    public function import(array $row, bool $dryRun): string
    {
        $order = $row['order_id'] ?? null;
        $status = $row['status'] ?? null;
        if (!is_string($order) || !Uuid::isValid($order) ||
            !in_array($status, ['preparing', 'shipped', 'delivered'], true)) {
            throw new \InvalidArgumentException('Invalid legacy shipment identifier or status.');
        }
        $order = strtolower($order);
        $address = [];
        foreach (['name', 'address', 'city', 'postalCode', 'country'] as $name) {
            $value = $row['shipping'][$name] ?? null;
            if (!is_string($value) || trim($value) === '' || mb_strlen($value) > 200) {
                throw new \InvalidArgumentException('Invalid legacy shipping address.');
            }
            $address[$name] = $value;
        }
        $carrier = self::optionalText($row['carrier'] ?? null, 80);
        $tracking = self::optionalText($row['tracking_number'] ?? null, 120);
        $created = self::timestamp($row['created_at'] ?? null);
        $shipped = self::timestamp($row['shipped_at'] ?? null);
        $delivered = self::timestamp($row['delivered_at'] ?? null);
        if ($created === null || ($status !== 'preparing' && (!$carrier || !$tracking || !$shipped)) ||
            ($status === 'delivered' && !$delivered) || ($delivered && $shipped && $delivered < $shipped)) {
            throw new \InvalidArgumentException('Incomplete legacy shipment state.');
        }
        if ($dryRun) {
            return $this->compareExisting($order, $status, $carrier, $tracking) ?? 'eligible';
        }

        return $this->db->transactional(function () use ($order,$status,$address,$carrier,$tracking,$created,$shipped,$delivered) {
            $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
            try {
                $this->db->insert('shipments', [
                    'id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:shipment:'.$order)->toString(),
                    'order_id' => $order,
                    'status' => $status,
                    'carrier' => $carrier,
                    'tracking_number' => $tracking,
                    'shipping_address' => json_encode($address, JSON_THROW_ON_ERROR),
                    'shipped_at' => $shipped,
                    'delivered_at' => $delivered,
                    'created_at' => $created,
                    'updated_at' => $now,
                ]);
            } catch (UniqueConstraintViolationException $error) {
                return $this->compareExisting($order, $status, $carrier, $tracking, true) ?? throw $error;
            }

            // Order already has this state. Keep an audit snapshot without re-emitting a transition.
            $event = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:shipment:'.$order.':legacy')->toString();
            $payload = json_encode(['order_id'=>$order, 'status'=>$status, 'carrier'=>$carrier, 'tracking_number'=>$tracking], JSON_THROW_ON_ERROR);
            $this->db->insert('shipment_events', [
                'id'=>$event, 'order_id'=>$order, 'source'=>'order-backfill', 'external_event_id'=>$event,
                'event_type'=>'shipment.legacy_imported', 'occurred_at'=>$delivered ?? $shipped ?? $created,
                'received_at'=>$now, 'payload_hash'=>hash('sha256', $payload), 'payload'=>$payload,
                'processing_status'=>'applied', 'processed_at'=>$now,
            ]);
            $this->db->executeStatement(
                "UPDATE shipment_outbox o INNER JOIN shipment_events e ON e.id=o.event_id
                 SET o.published_at=NULL,o.last_error=NULL WHERE e.order_id=? AND e.processing_status='deferred'",
                [$order],
            );

            return 'imported';
        });
    }

    private function compareExisting(string $order, string $status, ?string $carrier, ?string $tracking, bool $lock = false): ?string
    {
        $current = $this->db->fetchAssociative(
            'SELECT status, carrier, tracking_number FROM shipments WHERE order_id=?'.($lock ? ' FOR UPDATE' : ''),
            [$order],
        );
        if (!$current) {
            return null;
        }
        $ranks = ['preparing'=>1, 'shipped'=>2, 'delivered'=>3];
        $divergent = ($ranks[$current['status']] ?? 0) < $ranks[$status] ||
            ($tracking !== null && ($current['tracking_number'] !== $tracking ||
                strcasecmp((string) $current['carrier'], (string) $carrier) !== 0));

        return $divergent ? 'conflict' : 'existing';
    }

    private static function optionalText(mixed $value, int $limit): ?string
    {
        if ($value === null) return null;
        if (!is_string($value) || mb_strlen($value) > $limit) {
            throw new \InvalidArgumentException('Invalid legacy carrier or tracking number.');
        }

        return trim($value) === '' ? null : trim($value);
    }

    private static function timestamp(mixed $value): ?string
    {
        if ($value === null) return null;
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{6})?$/D', $value)) {
            throw new \InvalidArgumentException('Invalid legacy shipment timestamp.');
        }
        $format = str_contains($value, '.') ? 'Y-m-d H:i:s.u' : 'Y-m-d H:i:s';
        $parsed = \DateTimeImmutable::createFromFormat($format, $value, new \DateTimeZone('UTC'));
        if (!$parsed || $parsed->format($format) !== $value) {
            throw new \InvalidArgumentException('Invalid legacy shipment timestamp.');
        }

        return $parsed->format('Y-m-d H:i:s.u');
    }
}
