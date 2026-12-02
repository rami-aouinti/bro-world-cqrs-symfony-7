<?php
declare(strict_types=1);
namespace App\Payment\Application;

use Doctrine\DBAL\Connection;

/** Bounded polling. Remote reads always go through owner-bound application services. */
final readonly class SandboxReconciliation
{
    public function __construct(private Connection $db,private SandboxCheckoutLab $lab,private SandboxRefunds $refunds) {}

    public function run(int $limit=20): array
    {
        if ($limit<1||$limit>100) throw new \InvalidArgumentException('Invalid limit');
        if (!$this->lab->config()['enabled']) return ['enabled'=>false,'checked'=>0,'errors'=>0];
        if (!(int)$this->db->fetchOne("SELECT GET_LOCK('payment:sandbox:reconcile',0)")) return ['enabled'=>true,'checked'=>0,'errors'=>0,'busy'=>true];
        $checked=0;$errors=0;
        try {
            $jobs=$this->db->fetchAllAssociative("SELECT * FROM payment_sandbox_webhook_jobs WHERE processed_at IS NULL AND (next_retry_at IS NULL OR next_retry_at<=UTC_TIMESTAMP()) ORDER BY created_at LIMIT ".$limit);
            foreach($jobs as $job) {
                ++$checked;
                try {
                    $rows=$this->db->fetchAllAssociative('SELECT id,owner_hash FROM payment_sandbox_attempts WHERE provider=? AND provider_reference=?',[$job['provider'],$job['provider_reference']]);
                    if (!$rows) {
                        $this->db->executeStatement('UPDATE payment_sandbox_webhook_jobs SET next_retry_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE),attempts=attempts+1 WHERE provider=? AND event_id=?',[$job['provider'],$job['event_id']]);
                        continue;
                    }
                    if (count($rows)!==1) throw new \DomainException('Ambiguous provider reference');
                    $this->lab->refreshOwned($rows[0]['owner_hash'],$rows[0]['id']);
                    $this->db->update('payment_sandbox_webhook_jobs',['processed_at'=>gmdate('Y-m-d H:i:s')],['provider'=>$job['provider'],'event_id'=>$job['event_id']]);
                } catch (\Throwable) {
                    ++$errors;
                    $this->db->executeStatement('UPDATE payment_sandbox_webhook_jobs SET attempts=attempts+1,next_retry_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE provider=? AND event_id=?',[$job['provider'],$job['event_id']]);
                }
            }
            $rows=$this->db->fetchAllAssociative("SELECT id,owner_hash FROM payment_sandbox_attempts WHERE provider IN ('stripe','paypal') AND status IN ('pending','authorized') AND provider_reference IS NOT NULL AND (last_checked_at IS NULL OR last_checked_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE)) ORDER BY COALESCE(last_checked_at,created_at),id LIMIT ".$limit);
            foreach($rows as $row) {
                ++$checked;
                try {$this->lab->refreshOwned($row['owner_hash'],$row['id']);}catch(\Throwable){++$errors;}
                finally {$this->db->update('payment_sandbox_attempts',['last_checked_at'=>gmdate('Y-m-d H:i:s')],['id'=>$row['id']]);}
            }
            $rows=$this->db->fetchAllAssociative("SELECT r.attempt_id,r.operation_id,r.cents,a.owner_hash FROM payment_sandbox_refunds r JOIN payment_sandbox_attempts a ON a.id=r.attempt_id WHERE r.status IN ('created','pending') AND (r.last_checked_at IS NULL OR r.last_checked_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE)) AND (r.provider_reference IS NOT NULL OR r.created_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)) ORDER BY COALESCE(r.last_checked_at,r.created_at),r.operation_id LIMIT ".$limit);
            foreach($rows as $row) {
                ++$checked;
                try {$this->refunds->refund($row['owner_hash'],$row['attempt_id'],$row['operation_id'],(int)$row['cents']);}catch(\Throwable){++$errors;}
                finally {$this->db->update('payment_sandbox_refunds',['last_checked_at'=>gmdate('Y-m-d H:i:s')],['attempt_id'=>$row['attempt_id'],'operation_id'=>$row['operation_id']]);}
            }
            return ['enabled'=>true,'checked'=>$checked,'errors'=>$errors];
        } finally {$this->db->fetchOne("SELECT RELEASE_LOCK('payment:sandbox:reconcile')");}
    }
}
