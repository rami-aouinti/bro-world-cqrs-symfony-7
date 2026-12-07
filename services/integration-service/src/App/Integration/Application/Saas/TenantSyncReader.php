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
    private const FIELDS = 'j.id,j.mode,j.status,j.created_at,j.started_at,j.finished_at,j.processed_count,j.added_count,j.changed_count,j.unchanged_count,j.window_from,j.window_until,j.attempt_count,j.publication_count,j.heartbeat_at,j.retry_at,j.last_error_code,j.retry_of_job_id';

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
