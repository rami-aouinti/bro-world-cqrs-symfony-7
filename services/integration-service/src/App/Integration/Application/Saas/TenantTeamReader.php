<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantTeamReader
{
    public function __construct(private Connection $db) {}

    public function summary(string $organizationId, string $issuer, string $subject): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        // Scope the aggregate itself to an authorized owner/admin. No member
        // identifiers, email addresses or identity-provider claims are exposed.
        $rows=$this->db->fetchAllAssociative(
            "SELECT member.role,COUNT(*) AS total FROM saas_memberships actor JOIN saas_organizations o ON o.id=actor.organization_id JOIN saas_memberships member ON member.organization_id=o.id WHERE o.id=? AND actor.issuer=? AND actor.subject=? AND actor.role IN ('owner','admin') AND o.status IN ('active','pending') AND member.role IN ('owner','admin','member','viewer') GROUP BY member.role",
            [$organizationId,$issuer,$subject],
        );
        if (!$rows) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $roles=array_fill_keys(array_map(static fn(TenantRole $role):string=>$role->value,TenantRole::cases()),0);
        foreach ($rows as $row) {
            if (isset($roles[$row['role']])) {
                $roles[$row['role']]=(int)$row['total'];
            }
        }
        return ['roles'=>$roles,'total'=>array_sum($roles),'read_only'=>true];
    }
}
