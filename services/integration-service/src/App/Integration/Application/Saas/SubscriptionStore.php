<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class SubscriptionStore
{
    public function __construct(private Connection $db) {}

    public function findEligiblePlan(string $organizationId, \DateTimeImmutable $now): ?Plan
    {
        $row = $this->db->fetchAssociative(
            "SELECT s.plan, s.status, s.access_until FROM saas_subscriptions s INNER JOIN saas_organizations o ON o.id = s.organization_id WHERE o.id = ? AND o.status = 'active'",
            [$organizationId],
        );
        if (!$row || !is_string($row['plan']) || !is_string($row['status']) || !is_string($row['access_until'])) {
            return null;
        }
        $plan = Plan::tryFrom($row['plan']);
        $status = SubscriptionStatus::tryFrom($row['status']);
        $until = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $row['access_until'], new \DateTimeZone('UTC'));
        if (!$until || $until->format('Y-m-d H:i:s') !== $row['access_until']) {
            return null;
        }
        return $status?->permitsAccess($until, $now) ? $plan : null;
    }
}
