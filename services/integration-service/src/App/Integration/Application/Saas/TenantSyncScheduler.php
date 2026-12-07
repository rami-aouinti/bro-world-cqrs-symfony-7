<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantSyncScheduler
{
    public function __construct(private Connection $db, private TenantSyncJobStore $jobs) {}

    public function tick(): int
    {
        $due=$this->db->fetchAllAssociative('SELECT organization_id,draft_id FROM saas_sync_schedules WHERE enabled=1 AND next_run_at<=UTC_TIMESTAMP() ORDER BY next_run_at,organization_id,draft_id LIMIT 20');
        $count=0;
        foreach ($due as $candidate) {
            $count+=(int)$this->db->transactional(function () use ($candidate): bool {
                $scope=[$candidate['organization_id'],$candidate['draft_id']];
                $org=$this->db->fetchAssociative('SELECT id,status FROM saas_organizations WHERE id=? FOR UPDATE',[$scope[0]]);
                if (!$org) return false;
                $s=$this->db->fetchAssociative('SELECT * FROM saas_sync_schedules WHERE organization_id=? AND draft_id=? AND enabled=1 AND next_run_at<=UTC_TIMESTAMP() FOR UPDATE',$scope);
                if (!$s) return false;
                $draft=$this->db->fetchAssociative("SELECT credential_version,deleted_at,connector FROM saas_connector_drafts WHERE organization_id=? AND id=? FOR UPDATE",$scope);
                $minutes=(int)$s['interval_minutes'];
                $criteria=['organization_id'=>$scope[0],'draft_id'=>$scope[1]];
                if ($org['status']!=='active'||!$draft||$draft['deleted_at']!==null||$draft['connector']!=='shopware'||(int)$draft['credential_version']!==(int)$s['credential_version']||!in_array($minutes,TenantSyncScheduleStore::INTERVALS,true)) {
                    $this->db->update('saas_sync_schedules',['enabled'=>0,'last_error'=>'configuration_changed'],$criteria);
                    return false;
                }
                $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
                $next=$now->modify('+'.$minutes.' minutes')->format('Y-m-d H:i:s');
                try {
                    $job=$this->jobs->reserveWithinTransaction($scope[0],$s['actor_issuer'],$s['actor_subject'],$scope[1],'incremental');
                } catch (AccessDeniedException) {
                    $this->db->update('saas_sync_schedules',['enabled'=>0,'last_error'=>'authorization_unavailable'],$criteria);
                    return false;
                } catch (\DomainException) {
                    $this->db->update('saas_sync_schedules',['next_run_at'=>$next,'last_error'=>'admission_deferred'],$criteria);
                    return false;
                }
                $this->db->update('saas_sync_schedules',['next_run_at'=>$next,'last_run_at'=>$now->format('Y-m-d H:i:s'),'last_job_id'=>$job,'last_error'=>null],$criteria);
                return true;
            });
        }
        return $count;
    }
}
