<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsQuotaLimits;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class SmsDeliveryLedger
{
    public function __construct(private Connection $db)
    {
    }

    // Reservation is not permission to dispatch. The live transport remains disabled.
    // All reservations use a single configured billing currency.
    public function reserve(string $id, int $attempt, string $provider, int $costMicros, SmsQuotaLimits $limits): bool
    {
        if (!Uuid::isValid($id) || $attempt < 1 || $costMicros < 1 || !in_array($provider, ['twilio', 'vonage'], true)) {
            throw new \InvalidArgumentException('Invalid SMS reservation');
        }

        return $this->db->transactional(function () use ($id, $attempt, $provider, $costMicros, $limits): bool {
            $date = (string) $this->db->fetchOne('SELECT UTC_DATE()');
            $periods = ['day' => $date, 'month' => substr($date, 0, 7).'-01'];
            foreach ($periods as $kind => $start) {
                $this->db->executeStatement(
                    'INSERT INTO sms_quota_counters(period_kind,period_start) VALUES(?,?) ON DUPLICATE KEY UPDATE period_kind=period_kind',
                    [$kind, $start],
                );
                $counter = $this->db->fetchAssociative(
                    'SELECT reserved_count,reserved_micros FROM sms_quota_counters WHERE period_kind=? AND period_start=? FOR UPDATE',
                    [$kind, $start],
                );
                if (!$counter || !$limits->permits((int) $counter['reserved_count'], (int) $counter['reserved_micros'], $costMicros, $kind === 'month')) {
                    return false;
                }
            }

            // Serialize attempts for the same job, including attempts spanning UTC periods.
            $job = $this->db->fetchAssociative(
                "SELECT id FROM notifications WHERE id=? AND channel='sms' AND delivery_mode='live' FOR UPDATE",
                [$id],
            );
            if (!$job) {
                return false;
            }
            // Conservative: never reserve another attempt while an earlier outcome is unresolved or successful.
            $existing = $this->db->fetchOne(
                'SELECT 1 FROM sms_delivery_attempts WHERE notification_id=? LIMIT 1',
                [$id],
            );
            if ($existing !== false) {
                return false;
            }
            $this->db->executeStatement(
                "INSERT INTO sms_delivery_attempts(notification_id,attempt,provider,status,reserved_micros,created_at,updated_at) VALUES(?,?,?,'reserved',?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",
                [$id, $attempt, $provider, $costMicros],
            );
            foreach ($periods as $kind => $start) {
                $this->db->executeStatement(
                    'UPDATE sms_quota_counters SET reserved_count=reserved_count+1,reserved_micros=reserved_micros+? WHERE period_kind=? AND period_start=?',
                    [$costMicros, $kind, $start],
                );
            }

            return true;
        });
    }
}
