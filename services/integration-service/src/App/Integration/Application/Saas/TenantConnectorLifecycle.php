<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorLifecycle
{
    public function __construct(private Connection $db,private EntitlementService $entitlements,private CredentialVault $vault,private EndpointPolicy $policy) {}

    public function rename(string $org,string $issuer,string $actor,string $id,string $name): void
    {
        $name=trim($name);
        if ($name===''||strlen($name)>160) throw new \InvalidArgumentException('Invalid connector name.');
        $this->mutate($org,$issuer,$actor,$id,'renamed',static fn(array $row):array=>['name'=>$name]);
    }

    public function rotate(string $org,string $issuer,string $actor,string $id,#[\SensitiveParameter] array $credentials): void
    {
        $this->mutate($org,$issuer,$actor,$id,'credentials_rotated',function(array $row) use ($credentials): array {
            $input=TenantConnectorDraftInput::fromArray(['connector'=>$row['connector'],'name'=>$row['name'],'endpoint'=>$row['endpoint'],'credentials'=>$credentials],$this->policy);
            return ['credentials_ciphertext'=>$input->encryptedCredentials($this->vault,$row['organization_id'],$row['id']),'credential_version'=>(int)$row['credential_version']+1];
        });
    }

    public function remove(string $org,string $issuer,string $actor,string $id): void
    {
        $this->mutate($org,$issuer,$actor,$id,'deleted',static fn(array $row):array=>['deleted_at'=>gmdate('Y-m-d H:i:s'),'credentials_ciphertext'=>'','endpoint'=>'','name'=>'Deleted connector']);
    }

    private function mutate(string $org,string $issuer,string $actor,string $id,string $action,\Closure $change): void
    {
        TenantContext::validateIdentity($issuer,$actor);
        if (!Uuid::isValid($org)||!Uuid::isValid($id)) throw new AccessDeniedException('Connector unavailable.');
        if ($this->db->isTransactionActive()) throw new \LogicException('Lifecycle mutation requires its own transaction.');
        $this->db->transactional(function () use ($org,$issuer,$actor,$id,$action,$change): void {
            $locked=$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status='active' FOR UPDATE",[$org]);
            if (!is_string($locked)) throw new AccessDeniedException('Connector unavailable.');
            $this->entitlements->requireConnectionPlan($locked,$issuer,$actor,new \DateTimeImmutable('now',new \DateTimeZone('UTC')));
            $row=$this->db->fetchAssociative('SELECT id,organization_id,connector,name,endpoint,credential_version FROM saas_connector_drafts WHERE organization_id=? AND id=? AND deleted_at IS NULL FOR UPDATE',[$locked,$id]);
            if (!$row) throw new AccessDeniedException('Connector unavailable.');
            if ($this->db->fetchOne("SELECT id FROM saas_connector_diagnostic_attempts WHERE organization_id=? AND draft_id=? AND status='started' LIMIT 1 FOR UPDATE",[$locked,$id])) {
                throw new \DomainException('Wait for the current diagnostic to finish.');
            }
            if ($action !== 'renamed' && $this->db->fetchOne("SELECT id FROM saas_sync_jobs WHERE organization_id=? AND draft_id=? AND status IN ('queued','running') LIMIT 1 FOR UPDATE",[$locked,$id])) {
                throw new \DomainException('Wait for the current synchronization to finish.');
            }
            $at=gmdate('Y-m-d H:i:s');
            $this->db->update('saas_connector_drafts',$change($row)+['updated_at'=>$at],['id'=>$id,'organization_id'=>$locked]);
            $this->db->insert('saas_connector_lifecycle_audit',['id'=>Uuid::uuid4()->toString(),'organization_id'=>$locked,'draft_id'=>$id,'actor_issuer'=>$issuer,'actor_subject'=>$actor,'action'=>$action,'created_at'=>$at]);
        });
    }
}
