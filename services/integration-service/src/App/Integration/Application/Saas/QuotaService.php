<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class QuotaService
{
    public function __construct(private Connection $db, private EntitlementService $entitlements) {}

    // All tenant connection writers and subscription/membership mutations must
    // use the same organization lock. No external I/O inside the callback.
    public function withConnectionSlot(string $organizationId, string $issuer, string $subject, \Closure $create): array
    {
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        // Avoid stale snapshots from an outer transaction.
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Quota reservation requires its own transaction.');
        }

        return $this->db->transactional(function () use ($organizationId, $issuer, $subject, $create): array {
            $lockedId = $this->db->fetchOne(
                "SELECT id FROM saas_organizations WHERE id = ? AND status = 'active' FOR UPDATE",
                [$organizationId],
            );
            if (!is_string($lockedId)) {
                throw new AccessDeniedException('Organization unavailable.');
            }
            $plan = $this->entitlements->requireConnectionPlan($lockedId, $issuer, $subject, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            $count = (int) $this->db->fetchOne('SELECT (SELECT COUNT(*) FROM saas_connection_ownership WHERE organization_id = ?)+(SELECT COUNT(*) FROM saas_connector_drafts WHERE organization_id = ? AND deleted_at IS NULL)', [$lockedId,$lockedId]);
            if (!$plan->permitsAnotherConnection($count)) {
                throw new ConnectionQuotaExceeded('Connection quota exceeded.');
            }
            $connection = $create();
            if (!is_array($connection) || !is_string($connection['id'] ?? null) || !Uuid::isValid($connection['id'])) {
                throw new \LogicException('Invalid connection creation result.');
            }
            $this->db->insert('saas_connection_ownership', [
                'organization_id' => $lockedId,
                'connection_id' => $connection['id'],
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            return $connection;
        });
    }
}
