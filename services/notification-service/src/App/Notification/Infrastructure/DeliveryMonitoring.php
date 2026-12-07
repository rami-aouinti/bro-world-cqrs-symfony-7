<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class DeliveryMonitoring
{
    public function __construct(private Connection $db)
    {
    }

    public function overview(): array
    {
        $rows = $this->db->fetchAllAssociative("SELECT channel, status, COUNT(*) AS total,
            SUM(CASE WHEN status='queued' AND available_at<=UTC_TIMESTAMP(6) THEN 1 ELSE 0 END) AS due,
            SUM(CASE WHEN status='processing' AND lease_until<UTC_TIMESTAMP(6) THEN 1 ELSE 0 END) AS expired
            FROM notifications GROUP BY channel,status");
        $channels = [];
        foreach (['email', 'push'] as $channel) {
            $channels[$channel] = ['channel'=>$channel,'queued'=>0,'processing'=>0,'sent'=>0,'failed'=>0,'due'=>0,'expired_leases'=>0];
        }
        foreach ($rows as $row) {
            $channel = $row['channel'];
            $status = $row['status'];
            if (!isset($channels[$channel]) || !in_array($status, ['queued','processing','sent','failed'], true)) {
                continue;
            }
            $channels[$channel][$status] = (int) $row['total'];
            $channels[$channel]['due'] += (int) $row['due'];
            $channels[$channel]['expired_leases'] += (int) $row['expired'];
        }
        foreach ($channels as &$channel) {
            $terminal = $channel['sent'] + $channel['failed'];
            $channel['success_percent'] = $terminal === 0 ? null : round(100 * $channel['sent'] / $terminal, 2);
        }
        unset($channel);
        return ['channels'=>array_values($channels),'measurement'=>'lifetime_job_status','sent_means_transport_accepted'=>true,'as_of'=>gmdate(DATE_ATOM)];
    }

    public function timeline(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            throw new \InvalidArgumentException('Invalid notification reference');
        }
        return $this->db->transactional(function () use ($id): ?array {
            $job = $this->db->fetchAssociative('SELECT id,channel,status,attempts,created_at,completed_at,available_at,lease_until FROM notifications WHERE id=?', [$id]);
            if ($job === false) {
                return null;
            }
            $events = $this->db->fetchAllAssociative('SELECT event_type,occurred_at,failure_category,attempt,duration_ms FROM notification_events WHERE notification_id=? ORDER BY sequence DESC LIMIT 100', [$id]);
            $job['attempts'] = (int) $job['attempts'];
            return ['job'=>$job,'events'=>array_reverse($events),'history_limit'=>100,'timestamp_timezone'=>'UTC'];
        });
    }
}
