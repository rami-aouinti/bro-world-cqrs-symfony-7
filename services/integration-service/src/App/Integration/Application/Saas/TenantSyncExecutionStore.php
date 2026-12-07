<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class TenantSyncExecutionStore
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    /** Returns the exclusive execution token, or null for an unavailable job. */
    public function claim(TenantSyncMessage $message): ?string
    {
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Claim requires its own transaction.');
        }
        return $this->db->transactional(function () use ($message): ?string {
            $org = $this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE", [$message->organizationId]);
            if (!is_string($org)) {
                return null;
            }
            $scope = [$org, $message->draftId, $message->jobId];
            $job = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject,j.credential_version,d.credential_version AS current_version,d.deleted_at FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='queued' AND (j.retry_at IS NULL OR j.retry_at<=UTC_TIMESTAMP()) FOR UPDATE", $scope);
            if (!$job) {
                return null;
            }
            try {
                $this->entitlements->requireConnectionPlan($org, $job['actor_issuer'], $job['actor_subject'], new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                $eligible = $job['deleted_at'] === null && (int) $job['credential_version'] === (int) $job['current_version'];
            } catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException) {
                $eligible = false;
            }
            if (!$eligible) {
                $this->db->executeStatement("UPDATE saas_sync_jobs SET status='failed',finished_at=UTC_TIMESTAMP() WHERE organization_id=? AND draft_id=? AND id=? AND status='queued'", $scope);
                return null;
            }
            $token=Uuid::uuid4()->toString();
            $changed=$this->db->executeStatement("UPDATE saas_sync_jobs SET status='running',started_at=UTC_TIMESTAMP(),execution_token=?,heartbeat_at=UTC_TIMESTAMP(),lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 120 SECOND),attempt_count=attempt_count+1,retry_at=NULL WHERE organization_id=? AND draft_id=? AND id=? AND status='queued'",[$token,...$scope]);
            return $changed===1?$token:null;
        });
    }

    /** Renew only an unexpired lease owned by this attempt. */
    public function heartbeat(TenantSyncMessage $message,string $token): bool
    {
        $scope=[$message->organizationId,$message->draftId,$message->jobId,$token];
        // MySQL reports zero changed rows for two renewals in the same second;
        // the follow-up ownership check distinguishes that case from a lost lease.
        return $this->db->transactional(function () use ($scope): bool {
            $row=$this->db->fetchOne("SELECT id FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND id=? AND execution_token=? AND status='running' AND lease_until>UTC_TIMESTAMP() FOR UPDATE",$scope);
            if (!is_string($row)) return false;
            $this->db->executeStatement("UPDATE saas_sync_jobs SET heartbeat_at=UTC_TIMESTAMP(),lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 120 SECOND) WHERE organization_id=? AND draft_id=? AND id=? AND execution_token=? AND status='running' AND lease_until>UTC_TIMESTAMP()",$scope);
            return (bool)$this->db->fetchOne("SELECT id FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND id=? AND execution_token=? AND status='running' AND lease_until>UTC_TIMESTAMP()",$scope);
        });
    }

    /** Retry only a known transient provider failure while the worker still owns the lease. */
    public function retryTemporary(TenantSyncMessage $message,string $token,string $reason): bool
    {
        if (!in_array($reason,['network_unavailable','provider_throttled','provider_unavailable'],true)) {
            throw new \InvalidArgumentException('Invalid retry reason.');
        }
        return $this->db->transactional(function () use ($message,$token,$reason): bool {
            $org=$this->db->fetchAssociative('SELECT id,status FROM saas_organizations WHERE id=? FOR UPDATE',[$message->organizationId]);
            if (!$org) return false;
            $scope=[$message->organizationId,$message->draftId,$message->jobId];
            $job=$this->db->fetchAssociative("SELECT j.attempt_count,j.actor_issuer,j.actor_subject,j.credential_version,d.credential_version AS current_version,d.deleted_at FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.execution_token=? AND j.status='running' AND j.lease_until>UTC_TIMESTAMP() FOR UPDATE",[...$scope,$token]);
            if (!$job) return false;
            $eligible=$org['status']==='active'&&$job['deleted_at']===null&&(int)$job['credential_version']===(int)$job['current_version']&&(int)$job['attempt_count']<TenantSyncRecovery::MAX_ATTEMPTS;
            if ($eligible) {
                try {
                    $this->entitlements->requireConnectionPlan($org['id'],$job['actor_issuer'],$job['actor_subject'],new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
                } catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException) {
                    $eligible=false;
                }
            }
            $criteria=['organization_id'=>$scope[0],'draft_id'=>$scope[1],'id'=>$scope[2]];
            if (!$eligible) {
                $this->db->update('saas_sync_jobs',['status'=>'failed','finished_at'=>gmdate('Y-m-d H:i:s'),'execution_token'=>null,'lease_until'=>null,'retry_at'=>null,'last_error_code'=>$reason],$criteria);
                return true;
            }
            $delay=60*(2**max(0,(int)$job['attempt_count']-1));
            $retryAt=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->modify('+'.$delay.' seconds')->format('Y-m-d H:i:s');
            $this->db->executeStatement('DELETE FROM saas_sync_staged_products WHERE organization_id=? AND draft_id=? AND job_id=?',$scope);
            $this->db->update('saas_sync_jobs',['status'=>'queued','retry_at'=>$retryAt,'last_error_code'=>$reason,'started_at'=>null,'finished_at'=>null,'dispatched_at'=>null,'execution_token'=>null,'lease_until'=>null,'heartbeat_at'=>null,'processed_count'=>0,'added_count'=>0,'changed_count'=>0,'unchanged_count'=>0],$criteria);
            return true;
        });
    }

    /** Only the worker that successfully claimed the job may call this method. */
    public function finish(TenantSyncMessage $message, bool $success, string $token): bool
    {
        return $this->db->transactional(function () use ($message, $success, $token): bool {
            $org = $this->db->fetchOne('SELECT id FROM saas_organizations WHERE id=? FOR UPDATE', [$message->organizationId]);
            if (!is_string($org)) {
                return false;
            }
            $scope = [$org, $message->draftId, $message->jobId];
            if ($success) {
                $job = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject,j.credential_version,j.window_until,j.mode,j.processed_count FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id AND d.credential_version=j.credential_version WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='running' AND j.execution_token=? AND j.lease_until>UTC_TIMESTAMP() AND d.deleted_at IS NULL FOR UPDATE", [...$scope,$token]);
                if (!$job) {
                    $success = false;
                } else {
                    try {
                        $this->entitlements->requireConnectionPlan($org, $job['actor_issuer'], $job['actor_subject'], new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                    } catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException) {
                        $success = false;
                    }
                }
            }
            $changed = $this->db->executeStatement("UPDATE saas_sync_jobs SET status=?,finished_at=UTC_TIMESTAMP(),execution_token=NULL,lease_until=NULL WHERE organization_id=? AND draft_id=? AND id=? AND status='running' AND execution_token=? AND lease_until>UTC_TIMESTAMP()", [$success ? 'completed' : 'failed', ...$scope,$token]);
            if ($changed !== 1) {
                return false;
            }
            if ($success) {
                $version = (int) $job['credential_version'];
                $params = [$version, ...$scope];
                $stats = $this->db->fetchAssociative('SELECT COUNT(*) AS total, COALESCE(SUM(p.fingerprint IS NULL),0) AS invalid_count, COALESCE(SUM(r.external_id IS NULL),0) AS added_count, COALESCE(SUM(r.external_id IS NOT NULL AND r.fingerprint<>p.fingerprint),0) AS changed_count, COALESCE(SUM(r.external_id IS NOT NULL AND r.fingerprint=p.fingerprint),0) AS unchanged_count FROM saas_sync_staged_products p LEFT JOIN saas_sync_product_registry r ON r.organization_id=p.organization_id AND r.draft_id=p.draft_id AND r.external_id=p.external_id AND r.credential_version=? WHERE p.organization_id=? AND p.draft_id=? AND p.job_id=?', $params);
                if (!$stats || (int)$stats['invalid_count'] !== 0 || (int)$stats['total'] > 5000 || (int)$stats['total'] !== (int)$job['processed_count']) {
                    throw new \RuntimeException('Invalid reconciliation snapshot.');
                }
                // Capture differences against the previous committed registry before replacing it.
                $recorded = $this->db->executeStatement("INSERT INTO saas_sync_product_changes (organization_id,draft_id,job_id,credential_version,external_id,change_type,before_payload,after_payload,created_at) SELECT p.organization_id,p.draft_id,p.job_id,?,p.external_id,CASE WHEN r.external_id IS NULL THEN 'added' ELSE 'modified' END,r.payload,p.payload,UTC_TIMESTAMP() FROM saas_sync_staged_products p LEFT JOIN saas_sync_product_registry r ON r.organization_id=p.organization_id AND r.draft_id=p.draft_id AND r.external_id=p.external_id AND r.credential_version=? WHERE p.organization_id=? AND p.draft_id=? AND p.job_id=? AND (r.external_id IS NULL OR r.fingerprint<>p.fingerprint)",[$version,$version,...$scope]);
                if ($recorded !== (int)$stats['added_count'] + (int)$stats['changed_count']) {
                    throw new \RuntimeException('Product change history does not match reconciliation.');
                }
                // Presence is tentative: offset pagination cannot establish authoritative deletion.
                // An incremental result can establish presence, but never absence.
                $reappeared=(int)$this->db->fetchOne("SELECT COUNT(*) FROM saas_sync_staged_products p JOIN saas_sync_product_registry r ON r.organization_id=p.organization_id AND r.draft_id=p.draft_id AND r.external_id=p.external_id AND r.credential_version=? WHERE p.organization_id=? AND p.draft_id=? AND p.job_id=? AND r.missing_since IS NOT NULL",$params);
                $missing=0;
                if ($job['mode']==='full') {
                    $missing=(int)$this->db->fetchOne("SELECT COUNT(*) FROM saas_sync_product_registry r WHERE r.organization_id=? AND r.draft_id=? AND r.credential_version=? AND r.missing_since IS NULL AND NOT EXISTS (SELECT 1 FROM saas_sync_staged_products p WHERE p.organization_id=r.organization_id AND p.draft_id=r.draft_id AND p.job_id=? AND p.external_id=r.external_id)",[$org,$message->draftId,$version,$message->jobId]);
                    $this->db->executeStatement("UPDATE saas_sync_product_registry r SET r.missing_since=COALESCE(r.missing_since,UTC_TIMESTAMP()),r.missing_full_count=LEAST(r.missing_full_count+1,4294967295) WHERE r.organization_id=? AND r.draft_id=? AND r.credential_version=? AND NOT EXISTS (SELECT 1 FROM saas_sync_staged_products p WHERE p.organization_id=r.organization_id AND p.draft_id=r.draft_id AND p.job_id=? AND p.external_id=r.external_id)",[$org,$message->draftId,$version,$message->jobId]);
                }
                $this->db->executeStatement('INSERT INTO saas_sync_product_registry (organization_id,draft_id,credential_version,external_id,payload,fingerprint,last_job_id,updated_at) SELECT p.organization_id,p.draft_id,?,p.external_id,p.payload,p.fingerprint,p.job_id,UTC_TIMESTAMP() FROM saas_sync_staged_products p WHERE p.organization_id=? AND p.draft_id=? AND p.job_id=? ON DUPLICATE KEY UPDATE payload=VALUES(payload),fingerprint=VALUES(fingerprint),last_job_id=VALUES(last_job_id),updated_at=VALUES(updated_at),missing_since=NULL,missing_full_count=0', $params);
                $this->db->update('saas_sync_jobs', ['added_count'=>(int)$stats['added_count'],'changed_count'=>(int)$stats['changed_count'],'unchanged_count'=>(int)$stats['unchanged_count'],'newly_missing_count'=>$missing,'reappeared_count'=>$reappeared], ['organization_id'=>$org,'draft_id'=>$message->draftId,'id'=>$message->jobId]);
            }
            // Legacy jobs without an immutable window cannot establish a watermark.
            if ($success && is_string($job['window_until'] ?? null)) {
                $cursor = $this->db->fetchAssociative('SELECT credential_version,watermark FROM saas_sync_cursors WHERE organization_id=? AND draft_id=? FOR UPDATE', [$org,$message->draftId]);
                $version = (int) $job['credential_version'];
                $watermark = $job['window_until'];
                if (!$cursor) {
                    $this->db->insert('saas_sync_cursors', ['organization_id'=>$org,'draft_id'=>$message->draftId,'credential_version'=>$version,'watermark'=>$watermark,'updated_at'=>gmdate('Y-m-d H:i:s')]);
                } elseif ((int)$cursor['credential_version'] !== $version || $cursor['watermark'] < $watermark) {
                    $this->db->update('saas_sync_cursors', ['credential_version'=>$version,'watermark'=>$watermark,'updated_at'=>gmdate('Y-m-d H:i:s')], ['organization_id'=>$org,'draft_id'=>$message->draftId]);
                }
            }
            return true;
        });
    }
}
