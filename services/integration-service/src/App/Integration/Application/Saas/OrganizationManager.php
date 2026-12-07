<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class OrganizationManager
{
    public function __construct(private Connection $db) {}

    // Internal provisioning only. The identity must come from a trusted source.
    public function provision(string $name, string $slug, string $issuer, string $subject): string
    {
        $name = trim($name);
        if ($name === '' || strlen($name) > 160 || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?$/D', $slug)) {
            throw new \InvalidArgumentException('Invalid organization name or slug.');
        }
        TenantContext::validateIdentity($issuer, $subject);
        $id = Uuid::uuid4()->toString();
        $now = gmdate('Y-m-d H:i:s');

        $this->db->transactional(function () use ($id, $name, $slug, $issuer, $subject, $now): void {
            $this->db->insert('saas_organizations', [
                'id' => $id, 'name' => $name, 'slug' => $slug,
                'status' => 'pending', 'created_at' => $now,
            ]);
            $this->db->insert('saas_memberships', [
                'organization_id' => $id, 'issuer' => $issuer, 'subject' => $subject,
                'role' => TenantRole::Owner->value, 'created_at' => $now,
                'member_id' => Uuid::uuid4()->toString(),
            ]);
        });

        return $id;
    }
}
