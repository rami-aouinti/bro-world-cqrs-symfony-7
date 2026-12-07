<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantSyncScheduleStore
{
    public const INTERVALS = [15,30,60,120,360,720,1440,10080];

    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    public function read(string $org,string $issuer,string $subject,string $draft): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) throw new AccessDeniedException('Connector unavailable.');
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        $row=$this->db->fetchAssociative("SELECT d.credential_version AS current_version,c.watermark,s.enabled,s.credential_version AS schedule_version,s.interval_minutes,s.next_run_at,s.last_run_at,s.last_job_id,s.last_error FROM saas_connector_drafts d JOIN saas_organizations o ON o.id=d.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions sub ON sub.organization_id=o.id LEFT JOIN saas_sync_cursors c ON c.organization_id=d.organization_id AND c.draft_id=d.id AND c.credential_version=d.credential_version LEFT JOIN saas_sync_schedules s ON s.organization_id=d.organization_id AND s.draft_id=d.id WHERE d.organization_id=? AND d.id=? AND d.connector='shopware' AND d.deleted_at IS NULL AND o.status='active' AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND sub.status IN ('active','trialing') AND sub.access_until>UTC_TIMESTAMP()",[$org,$draft,$issuer,$subject]);
        if (!$row) throw new AccessDeniedException('Connector unavailable.');
        $valid=$row['schedule_version']!==null&&(int)$row['schedule_version']===(int)$row['current_version'];
        return [
            'enabled'=>$valid&&(bool)$row['enabled'],
            'interval_minutes'=>(int)($row['interval_minutes']??60),
            'next_run_at'=>$valid&&(bool)$row['enabled']?$row['next_run_at']:null,
            'last_run_at'=>$row['last_run_at'],
            'last_job_id'=>$row['last_job_id'],
            'last_error'=>$row['schedule_version']!==null&&!$valid?'configuration_changed':$row['last_error'],
            'cursor_ready'=>is_string($row['watermark']),
        ];
    }

    public function save(string $org,string $issuer,string $subject,string $draft,int $minutes,bool $enabled): void
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) {
            throw new AccessDeniedException('Connector unavailable.');
        }
        if (!in_array($minutes,self::INTERVALS,true)) {
            throw new \InvalidArgumentException('Unsupported schedule interval.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Schedule configuration requires its own transaction.');
        }
        $this->db->transactional(function () use ($org,$issuer,$subject,$draft,$minutes,$enabled): void {
            $locked=$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE",[$org]);
            if (!is_string($locked)) throw new AccessDeniedException('Connector unavailable.');
            $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
            $this->entitlements->requireConnectionPlan($locked,$issuer,$subject,$now);
            $row=$this->db->fetchAssociative("SELECT id,credential_version FROM saas_connector_drafts WHERE organization_id=? AND id=? AND connector='shopware' AND deleted_at IS NULL FOR UPDATE",[$locked,$draft]);
            if (!$row) throw new AccessDeniedException('Connector unavailable.');
            $version=(int)$row['credential_version'];
            if ($enabled && !$this->db->fetchOne('SELECT watermark FROM saas_sync_cursors WHERE organization_id=? AND draft_id=? AND credential_version=?',[$locked,$draft,$version])) {
                throw new \DomainException('A completed full synchronization is required.');
            }
            $next=$now->modify('+'.$minutes.' minutes')->format('Y-m-d H:i:s');
            $this->db->executeStatement('INSERT INTO saas_sync_schedules (organization_id,draft_id,actor_issuer,actor_subject,credential_version,interval_minutes,enabled,next_run_at) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE actor_issuer=VALUES(actor_issuer),actor_subject=VALUES(actor_subject),credential_version=VALUES(credential_version),interval_minutes=VALUES(interval_minutes),enabled=VALUES(enabled),next_run_at=VALUES(next_run_at),last_error=NULL',[$locked,$draft,$issuer,$subject,$version,$minutes,(int)$enabled,$next]);
        });
    }
}
