<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class EntitlementService
{
    public function __construct(
        private TenantAccessGuard $guard,
        private SubscriptionStore $subscriptions,
    ) {}

    // Issuer and subject must originate from verified authentication.
    public function requireConnectionPlan(string $organizationId, string $issuer, string $subject, \DateTimeImmutable $now): Plan
    {
        $context = $this->guard->requireConnectionManagement($organizationId, $issuer, $subject);
        $plan = $this->subscriptions->findEligiblePlan($context->organizationId, $now);
        if ($plan === null) {
            throw new AccessDeniedException('Subscription unavailable.');
        }
        return $plan;
    }
}
