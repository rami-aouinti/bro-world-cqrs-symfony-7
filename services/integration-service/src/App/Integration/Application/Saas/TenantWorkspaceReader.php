<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantWorkspaceReader
{
    public function __construct(private Connection $db) {}

    public function organizations(string $issuer, string $subject): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        return $this->db->fetchAllAssociative("SELECT o.id,o.name,o.slug,o.status,m.role FROM saas_memberships m JOIN saas_organizations o ON o.id=m.organization_id WHERE m.issuer=? AND m.subject=? AND o.status IN ('pending','active','suspended') AND m.role IN ('owner','admin','member','viewer') ORDER BY o.name,o.id LIMIT 200",[$issuer,$subject]);
    }

    public function workspace(string $organizationId,string $issuer,string $subject,\DateTimeImmutable $now): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        // Each read scopes ownership and membership in the same SQL statement.
        // Pending and suspended organizations can view billing status, not resources.
        $row=$this->db->fetchAssociative("SELECT o.id,o.name,o.slug,o.status,m.role,s.plan,s.status AS subscription_status,s.access_until FROM saas_memberships m JOIN saas_organizations o ON o.id=m.organization_id LEFT JOIN saas_subscriptions s ON s.organization_id=o.id WHERE o.id=? AND m.issuer=? AND m.subject=? AND o.status IN ('pending','active','suspended') AND m.role IN ('owner','admin','member','viewer')",[$organizationId,$issuer,$subject]);
        if (!$row) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $plan=is_string($row['plan'])?Plan::tryFrom($row['plan']):null;
        $status=is_string($row['subscription_status'])?SubscriptionStatus::tryFrom($row['subscription_status']):null;
        $until=is_string($row['access_until'])?\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$row['access_until'],new \DateTimeZone('UTC')):false;
        $eligible=$row['status']==='active' && $plan!==null && $status!==null && $until!==false
            && $until->format('Y-m-d H:i:s')===$row['access_until'] && $status->permitsAccess($until,$now);
        $connections=[];
        $used=null;
        if ($eligible) {
            $usage=$this->db->fetchAssociative("SELECT COUNT(t.connection_id) AS used FROM saas_organizations o JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id LEFT JOIN saas_connection_ownership t ON t.organization_id=o.id WHERE o.id=? AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin','member','viewer') AND o.status='active' AND s.plan=? AND s.status IN ('active','trialing') AND s.access_until>? GROUP BY o.id",[$organizationId,$issuer,$subject,$plan->value,$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
            if (!$usage) {
                throw new AccessDeniedException('Organization unavailable.');
            }
            $used=(int)$usage['used'];
            $connections=$this->db->fetchAllAssociative("SELECT c.id,c.connector,c.name,c.enabled,c.created_at FROM saas_connection_ownership t JOIN integration_connections c ON c.id=t.connection_id JOIN saas_organizations o ON o.id=t.organization_id JOIN saas_memberships m ON m.organization_id=o.id JOIN saas_subscriptions s ON s.organization_id=o.id WHERE o.id=? AND m.issuer=? AND m.subject=? AND m.role IN ('owner','admin','member','viewer') AND o.status='active' AND s.plan=? AND s.status IN ('active','trialing') AND s.access_until>? ORDER BY c.created_at DESC,c.id DESC LIMIT 200",[$organizationId,$issuer,$subject,$plan->value,$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
        }
        return [
            'organization'=>['id'=>$row['id'],'name'=>$row['name'],'slug'=>$row['slug'],'status'=>$row['status'],'role'=>$row['role']],
            'subscription'=>['plan'=>$plan?->value,'status'=>$status?->value,'access_until'=>$row['access_until'],'eligible'=>$eligible],
            'limits'=>['connections'=>$plan?->connectorLimit(),'products'=>$plan?->productLimit()],
            'usage'=>['connections'=>$used,'remaining_connections'=>$used===null?null:max(0,$plan->connectorLimit()-$used),'products'=>null],
            'connections'=>$connections,
            'read_only'=>true,
        ];
    }
}
