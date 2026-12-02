<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Payments;

use App\Reporting\Application\Payments\ConflictingPaymentCapture;
use App\Reporting\Application\Payments\PaymentCaptureWriter;
use App\Reporting\Domain\PaymentCapture;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class DbalPaymentCaptureWriter implements PaymentCaptureWriter
{
    public function __construct(private Connection $db) {}

    public function record(PaymentCapture $capture): void
    {
        $this->db->transactional(function () use ($capture): void {
            $fact = [
                'event_id' => $capture->eventId,
                'order_id' => $capture->orderId,
                'aggregate_version' => $capture->aggregateVersion,
                'amount_minor' => $capture->amountMinor,
                'currency' => $capture->currency,
                'occurred_at' => $capture->occurredAt->format('Y-m-d H:i:s'),
            ];

            try {
                $this->db->insert('reporting_payment_capture', $fact);
            } catch (UniqueConstraintViolationException) {
                $stored = $this->db->fetchAssociative(
                    'SELECT order_id, aggregate_version, amount_minor, currency, occurred_at
                     FROM reporting_payment_capture WHERE event_id = ? FOR SHARE',
                    [$capture->eventId],
                );
                if ($stored !== false
                    && $stored['order_id'] === $fact['order_id']
                    && (int) $stored['aggregate_version'] === $fact['aggregate_version']
                    && (int) $stored['amount_minor'] === $fact['amount_minor']
                    && $stored['currency'] === $fact['currency']
                    && $stored['occurred_at'] === $fact['occurred_at']) {
                    return;
                }

                throw new ConflictingPaymentCapture('Conflicting payment capture identity.');
            }

            $this->db->executeStatement(
                'INSERT INTO reporting_daily_capture (day_utc, currency, amount_minor, capture_count)
                 VALUES (?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE amount_minor = amount_minor + ?, capture_count = capture_count + 1',
                [$capture->occurredAt->format('Y-m-d'), $capture->currency, $capture->amountMinor, $capture->amountMinor],
            );
        });
    }
}
