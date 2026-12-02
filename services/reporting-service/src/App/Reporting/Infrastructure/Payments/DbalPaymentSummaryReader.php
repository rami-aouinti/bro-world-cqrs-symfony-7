<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Payments;

use App\Reporting\Application\Payments\GetPaymentSummary;
use App\Reporting\Application\Payments\PaymentSummary;
use App\Reporting\Application\Payments\PaymentSummaryReader;
use Doctrine\DBAL\Connection;

final readonly class DbalPaymentSummaryReader implements PaymentSummaryReader
{
    public function __construct(private Connection $db) {}

    public function read(GetPaymentSummary $query): PaymentSummary
    {
        $rows = $this->db->fetchAllAssociative(
            "SELECT d.day_utc, d.currency, d.amount_minor, d.capture_count, d.refunded_minor, d.refund_count,
                    d.amount_minor - d.refunded_minor AS net_minor, progress.latest_ingested_at
             FROM (
                 SELECT DATE_FORMAT(MAX(received_at), '%Y-%m-%dT%H:%i:%s.%fZ') AS latest_ingested_at
                 FROM reporting_payment_capture
             ) AS progress
             LEFT JOIN reporting_daily_capture AS d ON d.day_utc >= ? AND d.day_utc < ?
             ORDER BY d.day_utc, d.currency",
            [$query->from, $query->to],
        );

        $days = [];
        foreach ($rows as $row) {
            if ($row['day_utc'] === null) {
                continue;
            }

            $days[] = [
                'day' => (string) $row['day_utc'],
                'currency' => (string) $row['currency'],
                'amountMinor' => (string) $row['amount_minor'],
                'captureCount' => (int) $row['capture_count'],
                'refundedMinor' => (string) $row['refunded_minor'],
                'refundCount' => (int) $row['refund_count'],
                'netMinor' => (string) $row['net_minor'],
            ];
        }

        return new PaymentSummary($days, $rows[0]['latest_ingested_at'] ?? null);
    }
}
