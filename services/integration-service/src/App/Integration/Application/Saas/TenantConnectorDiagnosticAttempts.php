<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorDiagnosticAttempts
{
    public const HOURLY_LIMIT=10;
    public const DRAFT_COOLDOWN_SECONDS=60;

    public function __construct(private Connection $db,private EntitlementService $entitlements) {}

    public function reserve(string $org,string $issuer,string $subject,string $draft): string
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) {
            throw new AccessDeniedException('Connector unavailable.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Diagnostic reservation requires its own transaction.');
        }
        return $this->db->transactional(function () use ($org,$issuer,$subject,$draft): string {
            $locked=$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE",[$org]);
            if (!is_string($locked)) {
                throw new AccessDeniedException('Connector unavailable.');
            }
            $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
            $this->entitlements->requireConnectionPlan($locked,$issuer,$subject,$now);
            if (!$this->db->fetchOne("SELECT id FROM saas_connector_drafts WHERE organization_id=? AND id=? AND connector='shopware' AND deleted_at IS NULL FOR UPDATE",[$locked,$draft])) {
                throw new AccessDeniedException('Connector unavailable.');
            }
            $hour=(int)$this->db->fetchOne('SELECT COUNT(*) FROM saas_connector_diagnostic_attempts WHERE organization_id=? AND started_at>?',[$locked,$now->modify('-1 hour')->format('Y-m-d H:i:s')]);
            $recent=(int)$this->db->fetchOne('SELECT COUNT(*) FROM saas_connector_diagnostic_attempts WHERE organization_id=? AND draft_id=? AND started_at>?',[$locked,$draft,$now->modify('-'.self::DRAFT_COOLDOWN_SECONDS.' seconds')->format('Y-m-d H:i:s')]);
            $running=$this->db->fetchOne("SELECT id FROM saas_connector_diagnostic_attempts WHERE organization_id=? AND draft_id=? AND status='started' LIMIT 1 FOR UPDATE",[$locked,$draft]);
            if ($hour>=self::HOURLY_LIMIT||$recent>0||$running) {
                throw new ConnectorDiagnosticLimitExceeded('Diagnostic request limit reached.');
            }
            if ($this->db->fetchOne("SELECT id FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND status IN ('queued','running') LIMIT 1 FOR UPDATE",[$locked,$draft])) {
                throw new ConnectorDiagnosticLimitExceeded('Synchronization already pending.');
            }
            $id=Uuid::uuid4()->toString();
            $this->db->insert('saas_connector_diagnostic_attempts',['id'=>$id,'organization_id'=>$locked,'draft_id'=>$draft,'status'=>'started','started_at'=>$now->format('Y-m-d H:i:s')]);
            return $id;
        });
    }

    // Internal only; callers may finalize only a reservation they just obtained.
    public function finish(string $org,string $draft,string $attempt,string $status): void
    {
        if (!in_array($status,['authenticated','authentication_failed','unavailable','product_access_denied','product_read_allowed'],true)) {
            throw new \InvalidArgumentException('Invalid diagnostic status.');
        }
        $count=$this->db->update('saas_connector_diagnostic_attempts',['status'=>$status,'finished_at'=>gmdate('Y-m-d H:i:s')],['id'=>$attempt,'organization_id'=>$org,'draft_id'=>$draft,'status'=>'started']);
        if ($count!==1) {
            throw new \RuntimeException('Diagnostic reservation unavailable.');
        }
    }

    public function history(string $org,string $issuer,string $subject,string $draft): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($draft)) {
            throw new AccessDeniedException('Connector unavailable.');
        }
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        return $this->db->fetchAllAssociative("SELECT a.id,a.status,a.started_at,a.finished_at FROM saas_connector_diagnostic_attempts a JOIN saas_connector_drafts d ON d.id=a.draft_id AND d.organization_id=a.organization_id JOIN saas_organizations o ON o.id=a.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE a.organization_id=? AND a.draft_id=? AND d.deleted_at IS NULL AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND o.status='active' AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP() ORDER BY a.started_at DESC,a.id DESC LIMIT 50",[$org,$draft,$issuer,$subject]);
    }
}
