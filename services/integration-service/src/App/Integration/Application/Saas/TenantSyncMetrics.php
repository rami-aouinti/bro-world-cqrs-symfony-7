<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class TenantSyncMetrics
{
    public function __construct(private Connection $db) {}

    /** Global gauges, never tenant identifiers or provider payloads. */
    public function lines(): array
    {
        $lines=['# TYPE saas_sync_jobs gauge'];
        $counts=array_column($this->db->fetchAllAssociative("SELECT status,COUNT(*) AS total FROM saas_sync_jobs WHERE status IN ('queued','running') GROUP BY status"),'total','status');
        foreach (['queued','running'] as $status) {
            $lines[]='saas_sync_jobs{status="'.$status.'"} '.(int)($counts[$status]??0);
        }
        $row=$this->db->fetchAssociative("SELECT COUNT(CASE WHEN status='completed' THEN 1 END) AS completed,COUNT(CASE WHEN status='failed' THEN 1 END) AS failed,COUNT(CASE WHEN status='cancelled' THEN 1 END) AS cancelled,COALESCE(SUM(CASE WHEN status='completed' THEN processed_count ELSE 0 END),0) AS products,COALESCE(AVG(CASE WHEN status='completed' AND started_at IS NOT NULL THEN GREATEST(0,TIMESTAMPDIFF(SECOND,started_at,finished_at)) END),0) AS duration FROM saas_sync_jobs WHERE finished_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY AND finished_at<=UTC_TIMESTAMP()");
        $lines[]='# TYPE saas_sync_terminal_jobs_24h gauge';
        foreach (['completed','failed','cancelled'] as $status) {
            $lines[]='saas_sync_terminal_jobs_24h{status="'.$status.'"} '.(int)($row[$status]??0);
        }
        $lines[]='# TYPE saas_sync_products_processed_24h gauge';
        $lines[]='saas_sync_products_processed_24h '.(int)($row['products']??0);
        $lines[]='# TYPE saas_sync_completed_attempt_mean_seconds_24h gauge';
        $lines[]='saas_sync_completed_attempt_mean_seconds_24h '.number_format((float)($row['duration']??0),3,'.','');
        $lines[]='# TYPE saas_sync_retry_waiting gauge';
        $lines[]='saas_sync_retry_waiting '.(int)$this->db->fetchOne("SELECT COUNT(*) FROM saas_sync_jobs WHERE status='queued' AND retry_at>UTC_TIMESTAMP()");
        $lines[]='# TYPE saas_sync_expired_leases gauge';
        $lines[]='saas_sync_expired_leases '.(int)$this->db->fetchOne("SELECT COUNT(*) FROM saas_sync_jobs WHERE status='running' AND lease_until<=UTC_TIMESTAMP()");
        return $lines;
    }
}
