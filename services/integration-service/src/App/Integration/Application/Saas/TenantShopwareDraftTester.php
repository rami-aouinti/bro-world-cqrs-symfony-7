<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Domain\Connector\ConnectionTester;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantShopwareDraftTester
{
    // Use dedicated SaaS vault and endpoint policy. Internal only.
    public function __construct(private Connection $db,private EntitlementService $entitlements,private CredentialVault $vault,private EndpointPolicy $policy,private ConnectionTester $tester,private ?ShopwarePermissionProbe $permissionProbe=null) {}

    public function test(string $org,string $issuer,string $subject,string $id): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)||!Uuid::isValid($id)||$this->tester->type()!=='shopware') {
            throw new AccessDeniedException('Connector unavailable.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Remote testing must not run inside a transaction.');
        }
        $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
        // Scope the credential read to a currently authorized tenant.
        $row=$this->db->fetchAssociative("SELECT d.id,d.organization_id,d.connector,d.endpoint,d.credentials_ciphertext FROM saas_connector_drafts d JOIN saas_organizations o ON o.id=d.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE d.organization_id=? AND d.id=? AND d.connector='shopware' AND d.deleted_at IS NULL AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin') AND o.status='active' AND s.status IN ('active','trialing') AND s.access_until>UTC_TIMESTAMP()",[$org,$id,$issuer,$subject]);
        if (!$row) {
            throw new AccessDeniedException('Connector unavailable.');
        }
        $endpoint=$this->policy->normalize($row['endpoint']);
        if (!str_starts_with($endpoint,'https://')||$endpoint!==$row['endpoint']||$this->policy->isSandbox($endpoint)) {
            throw new AccessDeniedException('Connector endpoint unavailable.');
        }
        $credentials=$this->vault->decrypt($row['credentials_ciphertext'],TenantConnectorDraftInput::context($row['organization_id'],$row['id'],$row['connector'],$endpoint));
        try {
            // Validate current entitlement immediately before external I/O.
            $this->entitlements->requireConnectionPlan($org,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
            $status=$this->permissionProbe!==null
                ?$this->permissionProbe->probe($endpoint,$credentials)
                :($this->tester->test($endpoint,$credentials)?'authenticated':'authentication_failed');
        } finally {
            unset($credentials);
        }
        // Never return remote response bodies, tokens, endpoint or credentials.
        return ['id'=>$id,'status'=>$status,'scope'=>$this->permissionProbe!==null?'oauth_and_product_read':'oauth_token_only','can_synchronize'=>false];
    }
}
