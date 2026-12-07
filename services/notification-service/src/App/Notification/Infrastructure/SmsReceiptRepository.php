<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use Doctrine\DBAL\Connection;

final readonly class SmsReceiptRepository
{
    public function __construct(private Connection $db)
    {
    }

    // Trusted internal ingestion only. No public webhook is registered.
    public function record(string $provider, string $reference, SmsAttemptStatus $status): bool
    {
        if (!in_array($provider, ['twilio', 'vonage'], true)
            || !preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $reference)
            || !in_array($status, [SmsAttemptStatus::Delivered, SmsAttemptStatus::Undeliverable], true)) {
            throw new \InvalidArgumentException('Invalid normalized SMS receipt');
        }

        return $this->db->transactional(function () use ($provider, $reference, $status): bool {
            $attempt = $this->db->fetchAssociative(
                'SELECT notification_id,attempt,status FROM sms_delivery_attempts WHERE provider=? AND provider_reference=? FOR UPDATE',
                [$provider, $reference],
            );
            if (!$attempt) {
                // Unknown references require independent reconciliation; never infer ownership.
                return false;
            }
            $this->db->executeStatement(
                'INSERT INTO sms_delivery_receipts(provider,provider_reference,status,received_at) VALUES(?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE received_at=received_at',
                [$provider, $reference, $status->value],
            );
            $current = SmsAttemptStatus::tryFrom($attempt['status']);
            if ($current === $status) {
                return true;
            }
            if ($current === null || !$current->canTransitionTo($status)) {
                // Preserve conflicting terminal receipts for audit, without overwriting the outcome.
                return false;
            }

            return $this->db->executeStatement(
                'UPDATE sms_delivery_attempts SET status=?,updated_at=UTC_TIMESTAMP(6) WHERE notification_id=? AND attempt=? AND status=?',
                [$status->value, $attempt['notification_id'], $attempt['attempt'], $current->value],
            ) === 1;
        });
    }
}
