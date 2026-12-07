<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use App\Notification\Domain\SmsSegmentOutcome;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class SmsMultipartLedger
{
    public function __construct(private Connection $db)
    {
    }

    // Only a complete, validated provider acceptance may enter this method.
    // Unknown or partial acceptance must remain in reconciliation.
    public function accept(string $id, int $attempt, SmsProviderAcceptance $acceptance): bool
    {
        if (!Uuid::isValid($id) || $attempt < 1) {
            throw new \InvalidArgumentException('Invalid SMS attempt identity');
        }

        return $this->db->transactional(function () use ($id, $attempt, $acceptance): bool {
            $row = $this->db->fetchAssociative(
                'SELECT provider,status,provider_reference FROM sms_delivery_attempts WHERE notification_id=? AND attempt=? FOR UPDATE',
                [$id, $attempt],
            );
            if (!$row || $row['status'] !== SmsAttemptStatus::Dispatching->value || $row['provider_reference'] !== null) {
                return false;
            }
            foreach ($acceptance->references as $reference) {
                $this->db->executeStatement(
                    "INSERT INTO sms_delivery_segments(notification_id,attempt,provider,provider_reference,status,created_at,updated_at) VALUES(?,?,?,?,'accepted',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",
                    [$id, $attempt, $row['provider'], $reference],
                );
            }
            // Keep the legacy single-reference field empty for multipart attempts.
            // Legacy receipt handling must never finalize only the first segment.
            $this->db->executeStatement(
                "UPDATE sms_delivery_attempts SET status='accepted',updated_at=UTC_TIMESTAMP(6) WHERE notification_id=? AND attempt=?",
                [$id, $attempt],
            );

            return true;
        });
    }

    // Trusted internal caller only; signature validation belongs at the ingress boundary.
    public function receipt(string $provider, string $reference, SmsSegmentOutcome $outcome): bool
    {
        if (!in_array($provider, ['twilio', 'vonage'], true)
            || !preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $reference)
            || $outcome === SmsSegmentOutcome::Accepted) {
            throw new \InvalidArgumentException('Invalid terminal SMS segment receipt');
        }

        return $this->db->transactional(function () use ($provider, $reference, $outcome): bool {
            $owner = $this->db->fetchAssociative(
                'SELECT notification_id,attempt FROM sms_delivery_segments WHERE provider=? AND provider_reference=?',
                [$provider, $reference],
            );
            if (!$owner) {
                return false;
            }
            $keys = [$owner['notification_id'], $owner['attempt']];
            // All writers serialize on the parent before locking child rows.
            $parent = $this->db->fetchAssociative(
                'SELECT status FROM sms_delivery_attempts WHERE notification_id=? AND attempt=? FOR UPDATE',
                $keys,
            );
            if (!$parent) {
                return false;
            }
            $segment = $this->db->fetchAssociative(
                'SELECT status FROM sms_delivery_segments WHERE provider=? AND provider_reference=? FOR UPDATE',
                [$provider, $reference],
            );
            if (!$segment) {
                return false;
            }
            $this->db->executeStatement(
                'INSERT INTO sms_delivery_receipts(provider,provider_reference,status,received_at) VALUES(?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE received_at=received_at',
                [$provider, $reference, $outcome->value],
            );
            if ($segment['status'] === $outcome->value) {
                return true;
            }
            if ($segment['status'] !== SmsSegmentOutcome::Accepted->value || $parent['status'] !== SmsAttemptStatus::Accepted->value) {
                return false;
            }
            $this->db->executeStatement(
                'UPDATE sms_delivery_segments SET status=?,updated_at=UTC_TIMESTAMP(6) WHERE provider=? AND provider_reference=?',
                [$outcome->value, $provider, $reference],
            );
            $rows = $this->db->fetchFirstColumn(
                'SELECT status FROM sms_delivery_segments WHERE notification_id=? AND attempt=? FOR UPDATE',
                $keys,
            );
            $aggregate = SmsSegmentOutcome::aggregate(array_map(SmsSegmentOutcome::from(...), $rows));
            if ($aggregate !== SmsAttemptStatus::Accepted) {
                $this->db->executeStatement(
                    'UPDATE sms_delivery_attempts SET status=?,updated_at=UTC_TIMESTAMP(6) WHERE notification_id=? AND attempt=?',
                    [$aggregate->value, ...$keys],
                );
            }

            return true;
        });
    }
}
