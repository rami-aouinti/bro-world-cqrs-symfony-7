<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Shared\Application\UtcDateRange;
use Doctrine\DBAL\Connection;

final readonly class PaymentReportingSummary
{
    public function __construct(private Connection $db) {}

    public function read(UtcDateRange $range): array
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT DATE(e.occurred_at) AS day_utc, p.currency,
                    SUM(CASE WHEN e.event_type = 'captured' THEN e.amount ELSE 0 END) AS captured,
                    SUM(e.event_type = 'captured') AS capture_count,
                    SUM(CASE WHEN e.event_type <> 'captured' THEN e.amount ELSE 0 END) AS refunded,
                    SUM(e.event_type <> 'captured') AS refund_count,
                    SUM(CASE WHEN e.event_type = 'captured' THEN e.amount ELSE -e.amount END) AS net_minor
             FROM payment_events e INNER JOIN shop_payments p ON p.order_id = e.order_id
             WHERE e.occurred_at >= ? AND e.occurred_at < ?
               AND e.event_type IN ('captured', 'partially_refunded', 'refunded')
             GROUP BY DATE(e.occurred_at), p.currency
             ORDER BY day_utc, p.currency",
            [$range->from.' 00:00:00', $range->to.' 00:00:00'],
        );

        return array_map(static fn (array $row): array => [
            'day' => (string) $row['day_utc'],
            'currency' => (string) $row['currency'],
            'amountMinor' => (string) $row['captured'],
            'captureCount' => (int) $row['capture_count'],
            'refundedMinor' => (string) $row['refunded'],
            'refundCount' => (int) $row['refund_count'],
            'netMinor' => (string) $row['net_minor'],
        ], $rows);
    }
}
