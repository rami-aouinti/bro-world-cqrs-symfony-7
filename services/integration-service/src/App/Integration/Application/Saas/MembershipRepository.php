<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class MembershipRepository
{
    public function __construct(private Connection $db) {}

    public function findActiveRole(string $organizationId, string $issuer, string $subject): ?TenantRole
    {
        $role = $this->db->fetchOne(
            "SELECT m.role FROM saas_memberships m INNER JOIN saas_organizations o ON o.id = m.organization_id WHERE o.id = ? AND m.issuer = ? AND m.subject = ? AND o.status = 'active'",
            [$organizationId, $issuer, $subject],
        );

        return is_string($role) ? TenantRole::tryFrom($role) : null;
    }
}
