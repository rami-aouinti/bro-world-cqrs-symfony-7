<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectionReader
{
    public function __construct(private Connection $db, private TenantAccessGuard $guard, private SubscriptionStore $subscriptions) {}

    public function find(string $organizationId, string $issuer, string $subject, string $connectionId, \DateTimeImmutable $now): ?array
    {
        $context = $this->authorize($organizationId, $issuer, $subject, $now);
        if (!Uuid::isValid($connectionId)) {
            return null;
        }
        $row = $this->db->fetchAssociative(
            'SELECT c.id, c.connector, c.name, c.enabled, c.created_at FROM integration_connections c INNER JOIN saas_connection_ownership t ON t.connection_id = c.id WHERE t.organization_id = ? AND c.id = ?',
            [$context->organizationId, $connectionId],
        );
        return $row ?: null;
    }

    public function list(string $organizationId, string $issuer, string $subject, \DateTimeImmutable $now): array
    {
        $context = $this->authorize($organizationId, $issuer, $subject, $now);
        return $this->db->fetchAllAssociative(
            'SELECT c.id, c.connector, c.name, c.enabled, c.created_at FROM integration_connections c INNER JOIN saas_connection_ownership t ON t.connection_id = c.id WHERE t.organization_id = ? ORDER BY c.created_at DESC, c.id DESC LIMIT 200',
            [$context->organizationId],
        );
    }

    private function authorize(string $organizationId, string $issuer, string $subject, \DateTimeImmutable $now): TenantContext
    {
        $context = $this->guard->requireMembership($organizationId, $issuer, $subject);
        if ($this->subscriptions->findEligiblePlan($context->organizationId, $now) === null) {
            throw new AccessDeniedException('Subscription unavailable.');
        }
        return $context;
    }
}
