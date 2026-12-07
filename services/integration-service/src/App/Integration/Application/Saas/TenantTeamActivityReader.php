<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantTeamActivityReader
{
    public function __construct(private Connection $db) {}

    public function recent(string $org,string $issuer,string $subject,\DateTimeImmutable $now): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $params=[$org,$issuer,$subject];
        $scope=" FROM saas_organizations o JOIN saas_memberships actor ON actor.organization_id=o.id ";
        $where=" WHERE o.id=? AND actor.issuer=? AND actor.subject=? AND actor.role='owner' AND o.status IN ('active','pending')";
        if (!$this->db->fetchOne('SELECT o.id'.$scope.$where,$params)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        // Repeat authorization in each query. Do not select identity claims or token digests.
        $invitations=$this->db->fetchAllAssociative('SELECT i.id,i.role,i.created_at,i.expires_at,i.accepted_at,i.revoked_at'.$scope.'JOIN saas_team_invitations i ON i.organization_id=o.id'.$where.' ORDER BY i.created_at DESC,i.id DESC LIMIT 50',$params);
        $activity=$this->db->fetchAllAssociative('SELECT a.id,a.action,a.previous_role,a.next_role,a.created_at'.$scope.'JOIN saas_membership_audit a ON a.organization_id=o.id'.$where.' ORDER BY a.created_at DESC,a.id DESC LIMIT 50',$params);
        $at=$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        foreach ($invitations as &$row) {
            $row['status']=$row['accepted_at']!==null?'accepted':($row['revoked_at']!==null?'revoked':($row['expires_at']<=$at?'expired':'pending'));
        }
        unset($row);
        return ['invitations'=>$invitations,'activity'=>$activity,'limit'=>50,'read_only'=>true];
    }
}
