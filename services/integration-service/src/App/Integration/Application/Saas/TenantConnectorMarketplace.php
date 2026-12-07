<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use App\Integration\Application\ConnectorRegistry;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorMarketplace
{
    public function __construct(private Connection $db,private ConnectorRegistry $registry) {}

    public function catalog(string $org,string $issuer,string $subject): array
    {
        TenantContext::validateIdentity($issuer,$subject);
        if (!Uuid::isValid($org)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $role=$this->db->fetchOne("SELECT m.role FROM saas_memberships m JOIN saas_organizations o ON o.id=m.organization_id WHERE o.id=? AND m.issuer=? AND m.subject=? AND o.status IN ('active','pending') AND m.role IN ('owner','admin','member','viewer')",[$org,$issuer,$subject]);
        if (!is_string($role)||TenantRole::tryFrom($role)===null) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $items=[];
        foreach ($this->registry->all() as $id=>$definition) {
            // A platform adapter is not equivalent to an isolated SaaS workflow.
            $items[]=[
                'id'=>$id,'name'=>$definition['name'],'category'=>$definition['category'],
                'platform_capabilities'=>in_array($id,['shopware','pimcore'],true)?['products.read','products.delta']:['products.read'],
                'planned_capabilities'=>$definition['capabilities'],
                'customer_status'=>'preview','can_configure'=>false,'can_synchronize'=>false,
            ];
        }
        return ['items'=>$items,'read_only'=>true];
    }
}
