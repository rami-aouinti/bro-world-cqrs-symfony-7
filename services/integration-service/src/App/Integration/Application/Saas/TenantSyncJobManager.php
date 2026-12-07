<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantSyncJobManager
{
    public function __construct(private Connection $db,private EntitlementService $entitlements,private TenantSyncJobStore $jobs) {}

    public function cancel(string $org,string $issuer,string $subject,string $draft,string $job): void
    {
        $this->db->transactional(function () use ($org,$issuer,$subject,$draft,$job): void {
            $row=$this->lockJob($org,$issuer,$subject,$draft,$job);
            if ($row['status']==='cancelled') return;
            if (!in_array($row['status'],['queued','running'],true)) throw new \DomainException('Job cannot be cancelled.');
            $scope=['organization_id'=>$org,'draft_id'=>$draft,'id'=>$job];
            $this->db->update('saas_sync_jobs',['status'=>'cancelled','finished_at'=>gmdate('Y-m-d H:i:s'),'execution_token'=>null,'lease_until'=>null,'retry_at'=>null,'last_error_code'=>'cancelled_by_user'],$scope);
            $this->db->executeStatement('DELETE FROM saas_sync_staged_products WHERE organization_id=? AND draft_id=? AND job_id=?',[$org,$draft,$job]);
            $this->db->update('saas_sync_jobs',['processed_count'=>0,'added_count'=>0,'changed_count'=>0,'unchanged_count'=>0],$scope);
            $this->audit($org,$issuer,$subject,$draft,$job,'cancelled');
        });
    }

    public function retry(string $org,string $issuer,string $subject,string $draft,string $job): string
    {
        return $this->db->transactional(function () use ($org,$issuer,$subject,$draft,$job): string {
            $row=$this->lockJob($org,$issuer,$subject,$draft,$job);
            if (!in_array($row['status'],['failed','cancelled'],true)) throw new \DomainException('Job cannot be retried.');
            // Recompute the incremental window from the current committed cursor.
            // Never reuse an earlier job's staging or execution token.
            if ((int)$row['credential_version']!==(int)$row['current_version']) throw new \DomainException('Connector credentials changed; start a new synchronization.');
            $newId=$this->jobs->reserveWithinTransaction($org,$issuer,$subject,$draft,$row['mode']);
            $this->db->update('saas_sync_jobs',['retry_of_job_id'=>$job],['organization_id'=>$org,'draft_id'=>$draft,'id'=>$newId]);
            $this->audit($org,$issuer,$subject,$draft,$newId,'manual_retry');
            return $newId;
        });
    }

    private function lockJob(string $org,string $issuer,string $subject,string $draft,string $job): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        foreach ([$org,$draft,$job] as $id) {
            if (!Uuid::isValid($id)) throw new AccessDeniedException('Synchronization unavailable.');
        }
        if (!$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE",[$org])) throw new AccessDeniedException('Synchronization unavailable.');
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        $row=$this->db->fetchAssociative("SELECT j.status,j.mode,j.credential_version,d.credential_version AS current_version FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id WHERE j.organization_id=? AND j.draft_id=? AND j.id=? AND d.deleted_at IS NULL AND d.connector='shopware' FOR UPDATE",[$org,$draft,$job]);
        if (!$row) throw new AccessDeniedException('Synchronization unavailable.');
        return $row;
    }

    private function audit(string $org,string $issuer,string $subject,string $draft,string $job,string $action): void
    {
        $this->db->insert('saas_sync_job_audit',['id'=>Uuid::uuid4()->toString(),'organization_id'=>$org,'draft_id'=>$draft,'job_id'=>$job,'actor_issuer'=>$issuer,'actor_subject'=>$subject,'action'=>$action,'created_at'=>gmdate('Y-m-d H:i:s')]);
    }
}
