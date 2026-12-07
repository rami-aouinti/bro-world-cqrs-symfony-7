<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use Doctrine\DBAL\Connection;

final readonly class SmsGovernanceMetrics
{
    public function __construct(private Connection $db)
    {
    }

    public function snapshot(): array
    {
        $date = (string) $this->db->fetchOne('SELECT UTC_DATE()');
        $periods = ['day' => $date, 'month' => substr($date, 0, 7).'-01'];
        $quotas = [];
        foreach ($periods as $kind => $start) {
            $row = $this->db->fetchAssociative(
                'SELECT reserved_count,reserved_micros FROM sms_quota_counters WHERE period_kind=? AND period_start=?',
                [$kind, $start],
            );
            $quotas[$kind] = [
                'period_start' => $start,
                'reserved_count' => (int) ($row['reserved_count'] ?? 0),
                'reserved_micros' => (string) ($row['reserved_micros'] ?? '0'),
            ];
        }

        $attempts = $this->db->fetchAllAssociative('SELECT status, COUNT(*) AS total FROM sms_delivery_attempts GROUP BY status');
        $counts = array_column($attempts, 'total', 'status');
        $statuses = [];
        foreach (SmsAttemptStatus::cases() as $status) {
            $statuses[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $rows = $this->db->fetchAllAssociative("SELECT state, COUNT(*) AS total FROM sms_webhook_inbox GROUP BY state");
        $counts = array_column($rows, 'total', 'state');
        $inbox = [];
        foreach (['pending', 'applied', 'review'] as $state) {
            $inbox[$state] = (int) ($counts[$state] ?? 0);
        }
        $oldest = (int) $this->db->fetchOne("SELECT COALESCE(MAX(TIMESTAMPDIFF(SECOND,received_at,UTC_TIMESTAMP(6))),0) FROM sms_webhook_inbox WHERE state='pending'");

        return ['quotas' => $quotas, 'attempts' => $statuses, 'inbox' => $inbox, 'oldest_pending_seconds' => max(0, $oldest), 'live_dispatch_enabled' => false];
    }

    public function prometheusLines(): array
    {
        $snapshot = $this->snapshot();
        $lines = ['# TYPE notification_sms_reserved_count gauge'];
        foreach ($snapshot['quotas'] as $period => $quota) {
            $lines[] = sprintf('notification_sms_reserved_count{period="%s"} %d', $period, $quota['reserved_count']);
        }
        $lines[] = '# TYPE notification_sms_reserved_micros gauge';
        foreach ($snapshot['quotas'] as $period => $quota) {
            $lines[] = sprintf('notification_sms_reserved_micros{period="%s"} %s', $period, $quota['reserved_micros']);
        }
        $lines[] = '# TYPE notification_sms_attempts gauge';
        foreach ($snapshot['attempts'] as $status => $total) {
            $lines[] = sprintf('notification_sms_attempts{status="%s"} %d', $status, $total);
        }
        $lines[] = '# TYPE notification_sms_webhook_inbox gauge';
        foreach ($snapshot['inbox'] as $state => $total) {
            $lines[] = sprintf('notification_sms_webhook_inbox{state="%s"} %d', $state, $total);
        }
        $lines[] = '# TYPE notification_sms_webhook_oldest_pending_seconds gauge';
        $lines[] = sprintf('notification_sms_webhook_oldest_pending_seconds %d', $snapshot['oldest_pending_seconds']);
        $lines[] = '# TYPE notification_sms_live_dispatch_enabled gauge';
        $lines[] = 'notification_sms_live_dispatch_enabled 0';

        return $lines;
    }
}
