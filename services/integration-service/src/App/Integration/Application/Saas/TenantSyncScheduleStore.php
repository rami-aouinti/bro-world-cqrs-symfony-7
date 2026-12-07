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
