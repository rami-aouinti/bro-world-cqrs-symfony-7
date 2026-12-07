<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class TenantSyncRecovery
{
    public const MAX_ATTEMPTS=3;
    public const MAX_PUBLICATIONS_PER_ATTEMPT=3;

    public function __construct(private Connection $db) {}

    /** @return array{requeued:int,failed:int,republished_pending:int} */
    public function tick(): array
    {
        $result=['requeued'=>0,'failed'=>0,'republished_pending'=>0];
        $due=$this->db->fetchAllAssociative("SELECT organization_id,draft_id,id FROM saas_sync_jobs WHERE status='running' AND (lease_until<=UTC_TIMESTAMP() OR (lease_until IS NULL AND started_at<=UTC_TIMESTAMP()-INTERVAL 120 SECOND)) ORDER BY lease_until,id LIMIT 20");
        foreach ($due as $candidate) {
            $outcome=$this->db->transactional(function () use ($candidate): ?string {
                $scope=[$candidate['organization_id'],$candidate['draft_id'],$candidate['id']];
                $org=$this->db->fetchAssociative('SELECT id,status FROM saas_organizations WHERE id=? FOR UPDATE',[$scope[0]]);
                if (!$org) return null;
                $job=$this->db->fetchAssociative("SELECT attempt_count,credential_version FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND id=? AND status='running' AND (lease_until<=UTC_TIMESTAMP() OR (lease_until IS NULL AND started_at<=UTC_TIMESTAMP()-INTERVAL 120 SECOND)) FOR UPDATE",$scope);
                if (!$job) return null;
                $draft=$this->db->fetchAssociative('SELECT credential_version,deleted_at FROM saas_connector_drafts WHERE organization_id=? AND id=? FOR UPDATE',[$scope[0],$scope[1]]);
                $retry=$org['status']==='active'&&$draft&&$draft['deleted_at']===null&&(int)$draft['credential_version']===(int)$job['credential_version']&&(int)$job['attempt_count']<self::MAX_ATTEMPTS;
                $criteria=['organization_id'=>$scope[0],'draft_id'=>$scope[1],'id'=>$scope[2]];
                if (!$retry) {
                    $this->db->update('saas_sync_jobs',['status'=>'failed','finished_at'=>gmdate('Y-m-d H:i:s'),'execution_token'=>null,'lease_until'=>null,'retry_at'=>null,'last_error_code'=>'lease_expired_terminal'],$criteria);
                    return 'failed';
                }
                $delay=60 * (2 ** max(0,(int)$job['attempt_count']-1));
                $retryAt=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->modify('+'.$delay.' seconds')->format('Y-m-d H:i:s');
                $this->db->executeStatement('DELETE FROM saas_sync_staged_products WHERE organization_id=? AND draft_id=? AND job_id=?',$scope);
                $this->db->update('saas_sync_jobs',['status'=>'queued','retry_at'=>$retryAt,'last_error_code'=>'lease_expired','started_at'=>null,'finished_at'=>null,'dispatched_at'=>null,'execution_token'=>null,'lease_until'=>null,'heartbeat_at'=>null,'processed_count'=>0,'added_count'=>0,'changed_count'=>0,'unchanged_count'=>0],$criteria);
                return 'requeued';
            });
            if ($outcome!==null) ++$result[$outcome];
        }
        $queued=$this->db->fetchAllAssociative("SELECT organization_id,draft_id,id FROM saas_sync_jobs WHERE status='queued' AND dispatched_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE ORDER BY dispatched_at,id LIMIT 20");
        foreach ($queued as $candidate) {
            $outcome=$this->db->transactional(function () use ($candidate): ?string {
                $scope=[$candidate['organization_id'],$candidate['draft_id'],$candidate['id']];
                $org=$this->db->fetchAssociative('SELECT id,status FROM saas_organizations WHERE id=? FOR UPDATE',[$scope[0]]);
                if (!$org) return null;
                $job=$this->db->fetchAssociative("SELECT attempt_count,publication_count FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND id=? AND status='queued' AND dispatched_at<=UTC_TIMESTAMP()-INTERVAL 15 MINUTE FOR UPDATE",$scope);
                if (!$job) return null;
                $criteria=['organization_id'=>$scope[0],'draft_id'=>$scope[1],'id'=>$scope[2]];
                $limit=self::MAX_PUBLICATIONS_PER_ATTEMPT*(min(self::MAX_ATTEMPTS,(int)$job['attempt_count']+1));
                if ($org['status']!=='active'||(int)$job['publication_count'] >= $limit) {
                    $this->db->update('saas_sync_jobs',['status'=>'failed','finished_at'=>gmdate('Y-m-d H:i:s'),'retry_at'=>null,'last_error_code'=>'delivery_timeout'],$criteria);
                    return 'failed';
                }
                $this->db->update('saas_sync_jobs',['dispatched_at'=>null,'last_error_code'=>'delivery_timeout'],$criteria);
                return 'republished_pending';
            });
            if ($outcome!==null) ++$result[$outcome];
        }
        return $result;
    }
}
