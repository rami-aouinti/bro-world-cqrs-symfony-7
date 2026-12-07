<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\FailureCategory;
use Doctrine\DBAL\Connection;

final readonly class DeliveryMetrics
{
    public function __construct(private Connection $db, private ?WorkerTelemetry $telemetry = null, private ?SmsGovernanceMetrics $smsGovernance = null)
    {
    }

    public function render(): string
    {
        $jobs = $this->db->fetchAllAssociative("SELECT channel, status, COUNT(*) AS total,
            SUM(status='queued' AND available_at<=UTC_TIMESTAMP(6)) AS due,
            SUM(status='processing' AND lease_until<UTC_TIMESTAMP(6)) AS expired,
            MAX(CASE WHEN status='queued' AND available_at<=UTC_TIMESTAMP(6)
                THEN TIMESTAMPDIFF(SECOND, available_at, UTC_TIMESTAMP(6)) ELSE 0 END) AS age
            FROM notifications GROUP BY channel,status");
        $events = $this->db->fetchAllAssociative("SELECT event_type, COUNT(*) AS total
            FROM notification_events GROUP BY event_type");
        $recent = $this->db->fetchAllAssociative("SELECT event_type, failure_category, COUNT(*) AS total,
            COUNT(duration_ms) AS measured, COALESCE(SUM(duration_ms),0) AS duration_sum
            FROM notification_events WHERE occurred_at >= UTC_TIMESTAMP(6) - INTERVAL 1 HOUR
            AND event_type IN ('sent','failed','retry_scheduled') GROUP BY event_type,failure_category");

        $lines = ['# TYPE notification_jobs gauge'];
        $queue = [];
        foreach ($jobs as $row) {
            $queue[$row['channel']][$row['status']] = $row;
        }
        foreach (\App\Notification\Domain\NotificationChannel::observableValues() as $channel) {
            foreach (['queued','processing','sent','failed'] as $status) {
                $lines[] = sprintf('notification_jobs{channel="%s",status="%s"} %d', $channel, $status, $queue[$channel][$status]['total'] ?? 0);
            }
        }
        foreach (['due_jobs'=>['queued','due'], 'expired_leases'=>['processing','expired'], 'oldest_due_seconds'=>['queued','age']] as $metric => [$status,$field]) {
            $lines[] = '# TYPE notification_'.$metric.' gauge';
            foreach (\App\Notification\Domain\NotificationChannel::observableValues() as $channel) {
                $lines[] = sprintf('notification_%s{channel="%s"} %d', $metric, $channel, max(0,(int)($queue[$channel][$status][$field] ?? 0)));
            }
        }
        $counts = array_column($events,'total','event_type');
        // Keep the existing metric name and semantics for dashboard compatibility.
        $lines[] = '# TYPE notification_events_total counter';
        foreach (['queued','processing','retry_scheduled','sent','failed'] as $event) {
            $lines[] = sprintf('notification_events_total{event="%s"} %d', $event, $counts[$event] ?? 0);
        }

        $failures = [];
        $durations = [];
        foreach ($recent as $row) {
            $event = $row['event_type'];
            $category = FailureCategory::tryFrom((string)$row['failure_category'])?->value ?? FailureCategory::Unknown->value;
            if ($event !== 'sent') {
                $failures[$event][$category] = ($failures[$event][$category] ?? 0) + (int)$row['total'];
            }
            $durations[$event]['count'] = ($durations[$event]['count'] ?? 0) + (int)$row['measured'];
            $durations[$event]['sum'] = ($durations[$event]['sum'] ?? 0) + (float)$row['duration_sum'];
        }
        $lines[] = '# TYPE notification_failures_last_hour gauge';
        foreach (['failed','retry_scheduled'] as $event) {
            foreach (FailureCategory::cases() as $category) {
                $lines[] = sprintf('notification_failures_last_hour{event="%s",category="%s"} %d', $event, $category->value, $failures[$event][$category->value] ?? 0);
            }
        }
        $lines[] = '# TYPE notification_processing_measured_last_hour gauge';
        foreach (['sent','failed','retry_scheduled'] as $event) {
            $lines[] = sprintf('notification_processing_measured_last_hour{event="%s"} %d', $event, $durations[$event]['count'] ?? 0);
        }
        $lines[] = '# TYPE notification_processing_seconds_last_hour gauge';
        foreach (['sent','failed','retry_scheduled'] as $event) {
            $lines[] = sprintf('notification_processing_seconds_last_hour{event="%s"} %.6F', $event, ($durations[$event]['sum'] ?? 0)/1000);
        }
        if ($this->smsGovernance !== null) {
            try {
                $lines = array_merge($lines, $this->smsGovernance->prometheusLines());
                $lines[] = '# TYPE notification_sms_governance_available gauge';
                $lines[] = 'notification_sms_governance_available 1';
            } catch (\Doctrine\DBAL\Exception) {
                // Preserve existing delivery metrics during a rolling schema migration.
                $lines[] = '# TYPE notification_sms_governance_available gauge';
                $lines[] = 'notification_sms_governance_available 0';
            }
        }
        return implode("\n", array_merge($lines, $this->telemetry?->prometheusLines() ?? []))."\n";
    }
}
