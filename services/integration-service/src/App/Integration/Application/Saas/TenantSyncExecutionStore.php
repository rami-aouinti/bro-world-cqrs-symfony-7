<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class TenantSyncExecutionStore
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    /** Returns false for duplicate delivery or a job no longer eligible to run. */
    public function claim(TenantSyncMessage $message): bool
    {
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Claim requires its own transaction.');
        }
        return $this->db->transactional(function () use ($message): bool {
            $org = $this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE", [$message->organizationId]);
            if (!is_string($org)) {
                return false;
            }
            $scope = [$org, $message->draftId, $message->jobId];
            $job = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject,j.credential_version,d.credential_version AS current_version,d.deleted_at FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='queued' FOR UPDATE", $scope);
            if (!$job) {
                return false;
            }
            try {
                $this->entitlements->requireConnectionPlan($org, $job['actor_issuer'], $job['actor_subject'], new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                $eligible = $job['deleted_at'] === null && (int) $job['credential_version'] === (int) $job['current_version'];
            } catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException) {
                $eligible = false;
            }
            if (!$eligible) {
                $this->db->executeStatement("UPDATE saas_sync_jobs SET status='failed',finished_at=UTC_TIMESTAMP() WHERE organization_id=? AND draft_id=? AND id=? AND status='queued'", $scope);
                return false;
            }
            return $this->db->executeStatement("UPDATE saas_sync_jobs SET status='running',started_at=UTC_TIMESTAMP() WHERE organization_id=? AND draft_id=? AND id=? AND status='queued'", $scope) === 1;
        });
    }

    /** Only the worker that successfully claimed the job may call this method. */
    public function finish(TenantSyncMessage $message, bool $success): bool
    {
        return $this->db->transactional(function () use ($message, $success): bool {
            $org = $this->db->fetchOne('SELECT id FROM saas_organizations WHERE id=? FOR UPDATE', [$message->organizationId]);
            if (!is_string($org)) {
                return false;
            }
            $scope = [$org, $message->draftId, $message->jobId];
            if ($success) {
                $job = $this->db->fetchAssociative("SELECT j.actor_issuer,j.actor_subject,j.credential_version,j.window_until FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id AND d.credential_version=j.credential_version WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND j.status='running' AND d.deleted_at IS NULL FOR UPDATE", $scope);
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
            $changed = $this->db->executeStatement("UPDATE saas_sync_jobs SET status=?,finished_at=UTC_TIMESTAMP() WHERE organization_id=? AND draft_id=? AND id=? AND status='running'", [$success ? 'completed' : 'failed', ...$scope]);
            if ($changed !== 1) {
                return false;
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
