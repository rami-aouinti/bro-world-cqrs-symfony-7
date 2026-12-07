<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantSyncReader
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    private function authorize(string $org,string $issuer,string $subject,string $draft): void
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) throw new AccessDeniedException('Synchronization unavailable.');
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        if (!$this->db->fetchOne('SELECT id FROM saas_connector_drafts WHERE organization_id=? AND id=? AND deleted_at IS NULL',[$org,$draft])) throw new AccessDeniedException('Synchronization unavailable.');
    }

    private const SCOPE = " FROM saas_sync_jobs j JOIN saas_connector_drafts d ON d.organization_id=j.organization_id AND d.id=j.draft_id JOIN saas_organizations o ON o.id=j.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE j.organization_id=? AND j.draft_id=? AND d.deleted_at IS NULL AND o.status='active' AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP()";
    private const FIELDS = 'j.id,j.mode,j.status,j.created_at,j.started_at,j.finished_at,j.processed_count,j.added_count,j.changed_count,j.unchanged_count,j.window_from,j.window_until,j.attempt_count,j.publication_count,j.heartbeat_at,j.retry_at,j.last_error_code,j.retry_of_job_id,j.newly_missing_count,j.reappeared_count';

    public function jobs(string $org,string $issuer,string $subject,string $draft,int $offset=0): array
    {
        $this->authorize($org,$issuer,$subject,$draft);
        $offset=max(0,min(10000,$offset));
        return $this->db->fetchAllAssociative('SELECT '.self::FIELDS.self::SCOPE.' ORDER BY j.created_at DESC,j.id DESC LIMIT 50 OFFSET '.$offset,[$org,$draft,$issuer,$subject]);
    }

    public function detail(string $org,string $issuer,string $subject,string $draft,string $job): array
    {
        $this->authorize($org,$issuer,$subject,$draft);
        if (!Uuid::isValid($job)) throw new AccessDeniedException('Synchronization unavailable.');
        $row=$this->db->fetchAssociative('SELECT '.self::FIELDS.self::SCOPE.' AND j.id=?',[$org,$draft,$issuer,$subject,$job]);
        if (!$row) throw new AccessDeniedException('Synchronization unavailable.');
        return $row;
    }

    /** Management actions only; actor identifiers are not returned to the browser. */
    public function audit(string $org,string $issuer,string $subject,string $draft,string $job,int $offset=0): array
    {
        $this->detail($org,$issuer,$subject,$draft,$job);
        $offset=max(0,min(10000,$offset));
        $scope=str_replace(' FROM saas_sync_jobs j',' FROM saas_sync_jobs j JOIN saas_sync_job_audit a ON a.organization_id=j.organization_id AND a.draft_id=j.draft_id AND a.job_id=j.id',self::SCOPE);
        return $this->db->fetchAllAssociative('SELECT a.id,a.action,a.created_at'.$scope.' AND j.id=? ORDER BY a.created_at DESC,a.id DESC LIMIT 50 OFFSET '.$offset,[$org,$draft,$issuer,$subject,$job]);
    }

    /** Direct retry descendants, scoped to the same organization and draft. */
    public function retries(string $org,string $issuer,string $subject,string $draft,string $job,int $offset=0): array
    {
        $this->detail($org,$issuer,$subject,$draft,$job);
        $offset=max(0,min(10000,$offset));
        return $this->db->fetchAllAssociative('SELECT '.self::FIELDS.self::SCOPE.' AND j.retry_of_job_id=? ORDER BY j.created_at DESC,j.id DESC LIMIT 50 OFFSET '.$offset,[$org,$draft,$issuer,$subject,$job]);
    }

    /** Bounded daily terminal-job statistics, with no product or actor identifiers. */
    public function analytics(string $org,string $issuer,string $subject,string $draft,int $days): array
    {
        $this->authorize($org,$issuer,$subject,$draft);
        if (!in_array($days,[7,14,30],true)) throw new \InvalidArgumentException('Unsupported reporting period.');
        $end=new \DateTimeImmutable('today',new \DateTimeZone('UTC'));
        $start=$end->modify('-'.$days.' days');
        $scope=" FROM saas_sync_jobs j WHERE j.organization_id=? AND j.draft_id=? AND EXISTS (SELECT 1 FROM saas_connector_drafts d JOIN saas_organizations o ON o.id=d.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE d.organization_id=j.organization_id AND d.id=j.draft_id AND d.deleted_at IS NULL AND o.status='active' AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP())";
        $sql="SELECT DATE(j.finished_at) AS day, SUM(j.status='completed') AS completed, SUM(j.status='failed') AS failed, SUM(j.status='cancelled') AS cancelled, SUM(CASE WHEN j.status='completed' THEN j.processed_count ELSE 0 END) AS processed, SUM(CASE WHEN j.status='completed' THEN j.added_count ELSE 0 END) AS added, SUM(CASE WHEN j.status='completed' THEN j.changed_count ELSE 0 END) AS changed, SUM(CASE WHEN j.status='completed' THEN j.unchanged_count ELSE 0 END) AS unchanged, SUM(CASE WHEN j.status='completed' AND j.started_at IS NOT NULL THEN GREATEST(0,TIMESTAMPDIFF(SECOND,j.started_at,j.finished_at)) ELSE 0 END) AS duration_seconds, SUM(j.status='completed' AND j.started_at IS NOT NULL) AS duration_samples";
        $rows=$this->db->fetchAllAssociative($sql.$scope." AND j.finished_at>=? AND j.finished_at<? AND j.status IN ('completed','failed','cancelled') GROUP BY DATE(j.finished_at) ORDER BY day",[$org,$draft,$issuer,$subject,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s')]);
        $fields=['completed','failed','cancelled','processed','added','changed','unchanged','duration_seconds','duration_samples'];
        $totals=array_fill_keys($fields,0);
        $byDay=array_column($rows,null,'day');
        $series=[];
        for ($date=$start;$date<$end;$date=$date->modify('+1 day')) {
            $day=$date->format('Y-m-d');
            $item=['day'=>$day];
            foreach ($fields as $field) {
                $item[$field]=(int)($byDay[$day][$field]??0);
                $totals[$field]+=$item[$field];
            }
            $series[]=$item;
        }
        $terminal=$totals['completed']+$totals['failed'];
        $totals['success_rate']=$terminal>0?round(100*$totals['completed']/$terminal,2):null;
        $totals['mean_successful_attempt_seconds']=$totals['duration_samples']>0?round($totals['duration_seconds']/$totals['duration_samples'],2):null;
        return ['from'=>$start->format('Y-m-d'),'until_exclusive'=>$end->format('Y-m-d'),'timezone'=>'UTC','totals'=>$totals,'series'=>$series];
    }

    /** Read bounded committed change snapshots; never expose another tenant's staging. */
    public function changes(string $org,string $issuer,string $subject,string $draft,string $job,string $type='all',int $offset=0): array
    {
        $this->detail($org,$issuer,$subject,$draft,$job);
        if (!in_array($type,['all','added','modified'],true)) throw new \InvalidArgumentException('Unsupported change type.');
        $offset=max(0,min(10000,$offset));
        $scope=str_replace(' FROM saas_sync_jobs j',' FROM saas_sync_jobs j JOIN saas_sync_product_changes c ON c.organization_id=j.organization_id AND c.draft_id=j.draft_id AND c.job_id=j.id AND c.credential_version=j.credential_version',self::SCOPE);
        $params=[$org,$draft,$issuer,$subject,$job];
        $sql='SELECT c.external_id,c.change_type,c.before_payload,c.after_payload,c.created_at'.$scope." AND j.id=? AND j.status='completed'";
        if ($type!=='all') {
            $sql.=' AND c.change_type=?';
            $params[]=$type;
        }
        // A small page bounds decoded JSON and response memory on compact deployments.
        $rows=$this->db->fetchAllAssociative($sql.' ORDER BY c.external_id LIMIT 20 OFFSET '.$offset,$params);
        foreach ($rows as &$row) {
            $before=$row['before_payload']===null?null:json_decode($row['before_payload'],true,16,JSON_THROW_ON_ERROR);
            $after=json_decode($row['after_payload'],true,16,JSON_THROW_ON_ERROR);
            $row['fields']=TenantProductDiff::compare($before,$after);
            unset($row['before_payload'],$row['after_payload']);
        }
        unset($row);
        return $rows;
    }

    /** Current credential version only; absence is observational, never a deletion. */
    public function presence(string $org,string $issuer,string $subject,string $draft,string $filter='missing',int $offset=0): array
    {
        $this->authorize($org,$issuer,$subject,$draft);
        if (!in_array($filter,['all','present','missing'],true)) throw new \InvalidArgumentException('Unsupported presence filter.');
        $offset=max(0,min(10000,$offset));
        $scope=" FROM saas_sync_product_registry r JOIN saas_connector_drafts d ON d.organization_id=r.organization_id AND d.id=r.draft_id AND d.credential_version=r.credential_version WHERE r.organization_id=? AND r.draft_id=? AND d.deleted_at IS NULL AND EXISTS (SELECT 1 FROM saas_organizations o JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE o.id=r.organization_id AND o.status='active' AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP())";
        $params=[$org,$draft,$issuer,$subject];
        $totals=$this->db->fetchAssociative('SELECT COUNT(*) AS total,COALESCE(SUM(r.missing_since IS NOT NULL),0) AS missing'.$scope,$params);
        $where=match($filter) {
            'missing'=>' AND r.missing_since IS NOT NULL',
            'present'=>' AND r.missing_since IS NULL',
            default=>'',
        };
        $rows=$this->db->fetchAllAssociative('SELECT r.external_id,r.payload,r.updated_at AS last_seen_at,r.missing_since,r.missing_full_count'.$scope.$where.' ORDER BY r.external_id LIMIT 20 OFFSET '.$offset,$params);
        foreach ($rows as &$row) {
            $payload=json_decode($row['payload'],true,16,JSON_THROW_ON_ERROR);
            $row['sku']=$payload['productNumber']??null;
            $row['name']=$payload['name']??null;
            $row['missing_full_count']=(int)$row['missing_full_count'];
            unset($row['payload']);
        }
        unset($row);
        $total=(int)($totals['total']??0);
        $missing=(int)($totals['missing']??0);
        return ['items'=>$rows,'page_size'=>20,'total'=>$total,'missing'=>$missing,'present'=>$total-$missing];
    }

    public function products(string $org,string $issuer,string $subject,string $draft,string $job,int $offset=0): array
    {
        $this->detail($org,$issuer,$subject,$draft,$job);
        $offset=max(0,min(10000,$offset));
        $rows=$this->db->fetchAllAssociative('SELECT p.external_id,p.payload,p.updated_at'.str_replace(' FROM saas_sync_jobs j',' FROM saas_sync_jobs j JOIN saas_sync_staged_products p ON p.organization_id=j.organization_id AND p.draft_id=j.draft_id AND p.job_id=j.id',self::SCOPE)." AND j.id=? AND j.status='completed' ORDER BY p.external_id LIMIT 50 OFFSET ".$offset,[$org,$draft,$issuer,$subject,$job]);
        foreach ($rows as &$row) {
            $row['payload']=json_decode($row['payload'],true,16,JSON_THROW_ON_ERROR);
        }
        unset($row);
        return $rows;
    }
}
