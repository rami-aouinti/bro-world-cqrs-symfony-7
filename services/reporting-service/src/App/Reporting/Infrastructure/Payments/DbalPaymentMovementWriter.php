<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Payments;

use App\Reporting\Application\Payments\ConflictingPaymentMovement;
use App\Reporting\Application\Payments\PaymentMovementWriter;
use App\Reporting\Domain\PaymentMovement;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class DbalPaymentMovementWriter implements PaymentMovementWriter
{
    public function __construct(private Connection $db) {}

    public function record(PaymentMovement $movement): void
    {
        $this->db->transactional(function () use ($movement): void {
            $fact = [
                'event_id' => $movement->eventId,
                'order_id' => $movement->orderId,
                'aggregate_version' => $movement->aggregateVersion,
                'status' => $movement->status->value,
                'amount_minor' => $movement->amountMinor,
                'currency' => $movement->currency,
                'occurred_at' => $movement->occurredAt->format('Y-m-d H:i:s'),
            ];

            try {
                $this->db->insert('reporting_payment_capture', $fact);
            } catch (UniqueConstraintViolationException) {
                $stored = $this->db->fetchAssociative(
                    'SELECT order_id, aggregate_version, status, amount_minor, currency, occurred_at
                     FROM reporting_payment_capture WHERE event_id = ? FOR SHARE',
                    [$movement->eventId],
                );
                if ($stored !== false
                    && $stored['order_id'] === $fact['order_id']
                    && (int) $stored['aggregate_version'] === $fact['aggregate_version']
                    && $stored['status'] === $fact['status']
                    && (int) $stored['amount_minor'] === $fact['amount_minor']
                    && $stored['currency'] === $fact['currency']
                    && $stored['occurred_at'] === $fact['occurred_at']) {
                    return;
                }

                throw new ConflictingPaymentMovement('Conflicting payment movement identity.');
            }

            $isRefund = $movement->status->isRefund();
            $captured = $isRefund ? 0 : $movement->amountMinor;
            $refunded = $isRefund ? $movement->amountMinor : 0;
            $captureCount = $isRefund ? 0 : 1;
            $refundCount = $isRefund ? 1 : 0;
            $this->db->executeStatement(
                'INSERT INTO reporting_daily_capture
                    (day_utc, currency, amount_minor, capture_count, refunded_minor, refund_count)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE amount_minor = amount_minor + ?, capture_count = capture_count + ?,
                    refunded_minor = refunded_minor + ?, refund_count = refund_count + ?',
                [
                    $movement->occurredAt->format('Y-m-d'), $movement->currency,
                    $captured, $captureCount, $refunded, $refundCount,
                    $captured, $captureCount, $refunded, $refundCount,
                ],
            );
        });
    }
}
