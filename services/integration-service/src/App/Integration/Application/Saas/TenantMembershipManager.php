<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantMembershipManager
{
    public function __construct(private Connection $db) {}

    // Internal only. Ownership transfer requires a separate protocol.
    public function changeRole(string $org,string $issuer,string $actor,string $targetIssuer,string $targetSubject,TenantRole $role,\DateTimeImmutable $now): bool
    {
        if ($role===TenantRole::Owner) {
            throw new \InvalidArgumentException('Ownership transfer is not supported.');
        }
        return $this->mutate($org,$issuer,$actor,$targetIssuer,$targetSubject,$role,$now);
    }

    public function remove(string $org,string $issuer,string $actor,string $targetIssuer,string $targetSubject,\DateTimeImmutable $now): bool
    {
        return $this->mutate($org,$issuer,$actor,$targetIssuer,$targetSubject,null,$now);
    }

    private function mutate(string $org,string $issuer,string $actor,string $targetIssuer,string $targetSubject,?TenantRole $next,\DateTimeImmutable $now): bool
    {
        TenantContext::validateIdentity($issuer,$actor);
        TenantContext::validateIdentity($targetIssuer,$targetSubject);
        if (!Uuid::isValid($org)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        return $this->db->transactional(function () use ($org,$issuer,$actor,$targetIssuer,$targetSubject,$next,$now): bool {
            // Same lock order as invitations and quotas.
            if (!$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status IN ('pending','active') FOR UPDATE",[$org])) {
                throw new AccessDeniedException('Organization unavailable.');
            }
            if ($this->role($org,$issuer,$actor)!==TenantRole::Owner) {
                throw new AccessDeniedException('Organization unavailable.');
            }
            $previous=$this->role($org,$targetIssuer,$targetSubject);
            if ($previous===null||$previous===TenantRole::Owner) {
                throw new AccessDeniedException('Membership unavailable.');
            }
            if ($previous===$next) {
                return false;
            }
            $identity=['organization_id'=>$org,'issuer'=>$targetIssuer,'subject'=>$targetSubject,'role'=>$previous->value];
            $changed=$next===null
                ?$this->db->delete('saas_memberships',$identity)
                :$this->db->update('saas_memberships',['role'=>$next->value],$identity);
            if ($changed!==1) {
                throw new \RuntimeException('Membership changed concurrently.');
            }
            $at=$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            if ($next===null) {
                $this->db->executeStatement('UPDATE saas_team_invitations SET revoked_at=? WHERE organization_id=? AND target_issuer=? AND target_subject=? AND accepted_at IS NULL AND revoked_at IS NULL',[$at,$org,$targetIssuer,$targetSubject]);
            }
            $this->db->insert('saas_membership_audit',[
                'id'=>Uuid::uuid4()->toString(),'organization_id'=>$org,
                'actor_issuer'=>$issuer,'actor_subject'=>$actor,
                'target_issuer'=>$targetIssuer,'target_subject'=>$targetSubject,
                'action'=>$next===null?'member.removed':'member.role_changed',
                'previous_role'=>$previous->value,'next_role'=>$next?->value,'created_at'=>$at,
            ]);
            return true;
        });
    }

    private function role(string $org,string $issuer,string $subject): ?TenantRole
    {
        $value=$this->db->fetchOne('SELECT role FROM saas_memberships WHERE organization_id=? AND issuer=? AND subject=? FOR UPDATE',[$org,$issuer,$subject]);
        return is_string($value)?TenantRole::tryFrom($value):null;
    }
}
