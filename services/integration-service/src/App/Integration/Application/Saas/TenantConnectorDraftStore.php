<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorDraftStore
{
    // Dedicated SaaS vault instance must be configured with a separate key.
    public function __construct(private Connection $db,private EntitlementService $entitlements,private CredentialVault $vault,private EndpointPolicy $policy) {}

    // Internal only: no HTTP mutation or worker consumes these records.
    public function create(string $org,string $issuer,string $subject,#[\SensitiveParameter] array $input): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $draft=TenantConnectorDraftInput::fromArray($input,$this->policy);
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Draft reservation requires its own transaction.');
        }
        return $this->db->transactional(function () use ($org,$issuer,$subject,$draft): array {
            $locked=$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE",[$org]);
            if (!is_string($locked)) {
                throw new AccessDeniedException('Organization unavailable.');
            }
            $plan=$this->entitlements->requireConnectionPlan($locked,$issuer,$subject,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
            // Count both resource classes under the same organization lock.
            $count=(int)$this->db->fetchOne('SELECT (SELECT COUNT(*) FROM saas_connector_drafts WHERE organization_id=? AND deleted_at IS NULL)+(SELECT COUNT(*) FROM saas_connection_ownership WHERE organization_id=?)',[$locked,$locked]);
            if (!$plan->permitsAnotherConnection($count)) {
                throw new ConnectionQuotaExceeded('Connection quota exceeded.');
            }
            $id=Uuid::uuid4()->toString();
            $row=['id'=>$id,'organization_id'=>$locked,'connector'=>$draft->connector,'name'=>$draft->name,'endpoint'=>$draft->endpoint,'created_at'=>gmdate('Y-m-d H:i:s')];
            $this->db->insert('saas_connector_drafts',$row+['credentials_ciphertext'=>$draft->encryptedCredentials($this->vault,$locked,$id)]);
            unset($row['endpoint'],$row['organization_id']);
            return $row+['status'=>'draft','can_synchronize'=>false];
        });
    }
}
