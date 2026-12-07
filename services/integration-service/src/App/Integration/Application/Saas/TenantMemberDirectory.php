<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantMemberDirectory
{
    public function __construct(private Connection $db,private TenantMembershipManager $manager) {}

    public function list(string $org,string $issuer,string $actor,int $offset=0): array
    {
        TenantContext::validateIdentity($issuer,$actor);
        if (!Uuid::isValid($org)||$offset<0||$offset>10000) {
            throw new \InvalidArgumentException('Invalid member request.');
        }
        $this->authorize($org,$issuer,$actor,false);
        $rows=$this->db->fetchAllAssociative("SELECT m.member_id AS id,m.role,m.created_at FROM saas_memberships m JOIN saas_organizations o ON o.id=m.organization_id JOIN saas_memberships actor ON actor.organization_id=o.id WHERE o.id=? AND actor.issuer=? AND actor.subject=? AND actor.role='owner' AND o.status IN ('active','pending') ORDER BY m.created_at,m.member_id LIMIT 51 OFFSET ".$offset,[$org,$issuer,$actor]);
        return ['items'=>array_slice($rows,0,50),'next_offset'=>count($rows)>50&&$offset<10000?$offset+50:null];
    }

    public function mutate(string $org,string $issuer,string $actor,string $member,?TenantRole $role,\DateTimeImmutable $now): bool
    {
        TenantContext::validateIdentity($issuer,$actor);
        if (!Uuid::isValid($org)||!Uuid::isValid($member)) {
            throw new AccessDeniedException('Membership unavailable.');
        }
        return $this->db->transactional(function () use ($org,$issuer,$actor,$member,$role,$now): bool {
            $this->authorize($org,$issuer,$actor,true);
            $target=$this->db->fetchAssociative('SELECT issuer,subject FROM saas_memberships WHERE organization_id=? AND member_id=? FOR UPDATE',[$org,$member]);
            if (!$target) {
                throw new AccessDeniedException('Membership unavailable.');
            }
            return $role===null
                ?$this->manager->remove($org,$issuer,$actor,$target['issuer'],$target['subject'],$now)
                :$this->manager->changeRole($org,$issuer,$actor,$target['issuer'],$target['subject'],$role,$now);
        });
    }

    private function authorize(string $org,string $issuer,string $actor,bool $lock): void
    {
        if ($lock&&!$this->db->fetchOne("SELECT id FROM saas_organizations WHERE id=? AND status IN ('active','pending') FOR UPDATE",[$org])) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        if (!$this->db->fetchOne("SELECT m.organization_id FROM saas_memberships m JOIN saas_organizations o ON o.id=m.organization_id WHERE o.id=? AND m.issuer=? AND m.subject=? AND m.role='owner' AND o.status IN ('active','pending')".($lock?' FOR UPDATE':''),[$org,$issuer,$actor])) {
            throw new AccessDeniedException('Organization unavailable.');
        }
    }
}
