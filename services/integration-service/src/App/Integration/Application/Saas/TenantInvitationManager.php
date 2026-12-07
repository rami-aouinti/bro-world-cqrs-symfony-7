<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantInvitationManager
{
    public function __construct(private Connection $db) {}

    // Internal only: target identity must be resolved from a trusted directory.
    // Never use an unverified email claim or arbitrary customer-supplied subject.
    public function issue(string $org,string $issuer,string $actor,string $targetIssuer,string $targetSubject,TenantRole $role,\DateTimeImmutable $now): array
    {
        TenantContext::validateIdentity($issuer,$actor);
        TenantContext::validateIdentity($targetIssuer,$targetSubject);
        TeamInvitationToken::validateRole($role);
        $token=TeamInvitationToken::issue();
        $id=Uuid::uuid4()->toString();
        return $this->db->transactional(function () use ($org,$issuer,$actor,$targetIssuer,$targetSubject,$role,$now,$token,$id): array {
            $this->lockOrganization($org);
            $this->requireOwner($org,$issuer,$actor);
            if ($this->membership($org,$targetIssuer,$targetSubject)!==false) {
                throw new \DomainException('Identity already belongs to this organization.');
            }
            $at=$this->utc($now);
            // Replace outstanding invitations under the same organization lock.
            $this->db->executeStatement('UPDATE saas_team_invitations SET revoked_at=? WHERE organization_id=? AND target_issuer=? AND target_subject=? AND accepted_at IS NULL AND revoked_at IS NULL',[$at,$org,$targetIssuer,$targetSubject]);
            $expires=$this->utc($now->modify('+24 hours'));
            $this->db->insert('saas_team_invitations',[
                'id'=>$id,'organization_id'=>$org,'target_issuer'=>$targetIssuer,'target_subject'=>$targetSubject,
                'role'=>$role->value,'token_hash'=>TeamInvitationToken::digest($token),'created_at'=>$at,'expires_at'=>$expires,
            ]);
            return ['id'=>$id,'token'=>$token,'expires_at'=>$expires];
        });
    }

    public function accept(string $org,string $issuer,string $subject,string $token,\DateTimeImmutable $now): void
    {
        TenantContext::validateIdentity($issuer,$subject);
        $digest=TeamInvitationToken::digest($token);
        $this->db->transactional(function () use ($org,$issuer,$subject,$digest,$now): void {
            $this->lockOrganization($org);
            $at=$this->utc($now);
            $row=$this->db->fetchAssociative('SELECT id,role FROM saas_team_invitations WHERE organization_id=? AND token_hash=? AND target_issuer=? AND target_subject=? AND accepted_at IS NULL AND revoked_at IS NULL AND expires_at>? FOR UPDATE',[$org,$digest,$issuer,$subject,$at]);
            $role=$row?TenantRole::tryFrom($row['role']):null;
            if ($role===null||$role===TenantRole::Owner||$this->membership($org,$issuer,$subject)!==false) {
                throw new AccessDeniedException('Invitation unavailable.');
            }
            $this->db->insert('saas_memberships',['organization_id'=>$org,'issuer'=>$issuer,'subject'=>$subject,'role'=>$role->value,'created_at'=>$at,'member_id'=>Uuid::uuid4()->toString()]);
            $this->db->executeStatement('UPDATE saas_team_invitations SET accepted_at=? WHERE id=? AND organization_id=?',[$at,$row['id'],$org]);
        });
    }

    public function revoke(string $org,string $issuer,string $subject,string $id,\DateTimeImmutable $now): void
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($id)) {
            throw new AccessDeniedException('Invitation unavailable.');
        }
        $this->db->transactional(function () use ($org,$issuer,$subject,$id,$now): void {
            $this->lockOrganization($org);
            $this->requireOwner($org,$issuer,$subject);
            $this->db->executeStatement('UPDATE saas_team_invitations SET revoked_at=? WHERE id=? AND organization_id=? AND accepted_at IS NULL AND revoked_at IS NULL',[$this->utc($now),$id,$org]);
        });
    }

    private function lockOrganization(string $org): void
    {
        if (!Uuid::isValid($org)||!$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status IN ('pending','active') FOR UPDATE",[$org])) {
            throw new AccessDeniedException('Organization unavailable.');
        }
    }

    private function requireOwner(string $org,string $issuer,string $subject): void
    {
        if ($this->membership($org,$issuer,$subject)!==TenantRole::Owner->value) {
            throw new AccessDeniedException('Organization unavailable.');
        }
    }

    private function membership(string $org,string $issuer,string $subject): mixed
    {
        return $this->db->fetchOne('SELECT role FROM saas_memberships WHERE organization_id=? AND issuer=? AND subject=? FOR UPDATE',[$org,$issuer,$subject]);
    }

    private function utc(\DateTimeImmutable $now): string
    {
        return $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
