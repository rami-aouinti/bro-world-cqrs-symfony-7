<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorDraftReader
{
    public function __construct(private Connection $db,private EntitlementService $entitlements) {}

    public function list(string $org,string $issuer,string $subject): array
    {
        $this->authorize($org,$issuer,$subject);
        return $this->db->fetchAllAssociative("SELECT d.id,d.connector,d.name,d.created_at,'draft' AS status FROM saas_connector_drafts d JOIN saas_organizations o ON o.id=d.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE d.organization_id=? AND d.deleted_at IS NULL AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND o.status='active' AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP() ORDER BY d.created_at DESC,d.id DESC LIMIT 200",[$org,$issuer,$subject]);
    }

    public function requireOwned(string $org,string $issuer,string $subject,string $draft): void
    {
        $this->authorize($org,$issuer,$subject);
        if (!Uuid::isValid($draft)||!$this->db->fetchOne("SELECT d.id FROM saas_connector_drafts d JOIN saas_memberships m ON m.organization_id=d.organization_id JOIN saas_organizations o ON o.id=d.organization_id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE d.organization_id=? AND d.id=? AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND o.status='active' AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP()",[$org,$draft,$issuer,$subject])) {
            throw new AccessDeniedException('Connector unavailable.');
        }
    }

    private function authorize(string $org,string $issuer,string $subject): void
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
    }
}
