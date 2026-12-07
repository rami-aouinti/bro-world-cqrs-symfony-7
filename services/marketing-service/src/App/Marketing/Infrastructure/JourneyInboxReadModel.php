<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use Doctrine\DBAL\Connection;

final readonly class JourneyInboxReadModel
{
    public function __construct(private Connection $db)
    {
    }

    public function summary(): array
    {
        $row = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS total, MIN(received_at) AS first_received_at, MAX(received_at) AS last_received_at, COALESCE(SUM(received_at >= UTC_TIMESTAMP(6) - INTERVAL 24 HOUR), 0) AS recent FROM marketing_journey_purchase_inbox'
        );

        return [
            'received_total' => (int) ($row['total'] ?? 0),
            'received_last_24h' => (int) ($row['recent'] ?? 0),
            'first_received_at_utc' => $row['first_received_at'] ?? null,
            'last_received_at_utc' => $row['last_received_at'] ?? null,
            'automatic_dispatch' => false,
        ];
    }

    public function overview(): array
    {
        $end = new \DateTimeImmutable('tomorrow', new \DateTimeZone('UTC'));
        $start = $end->modify('-7 days');
        $rows = $this->db->fetchAllAssociative(
            'SELECT DATE(received_at) AS day, COUNT(*) AS total FROM marketing_journey_purchase_inbox WHERE received_at >= ? AND received_at < ? GROUP BY DATE(received_at) ORDER BY day',
            [$start->format('Y-m-d'), $end->format('Y-m-d')]
        );
        $indexed = array_column($rows, 'total', 'day');
        $series = [];
        for ($i = 0; $i < 7; ++$i) {
            $day = $start->modify('+' . $i . ' days')->format('Y-m-d');
            $series[] = ['day' => $day, 'received' => (int) ($indexed[$day] ?? 0)];
        }

        return $this->summary() + [
            'series' => $series,
            'includes_partial_current_day' => true,
            'measurement' => 'unique_purchase_receipts',
            'queue_metrics_available' => false,
        ];
    }
}
