<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantAccessGuard
{
    public function __construct(private MembershipRepository $memberships) {}

    // Identity arguments must originate from a verified authentication context, never a request body/header.
    public function requireMembership(string $organizationId, string $issuer, string $subject): TenantContext
    {
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Organization unavailable.');
        }

        try {
            TenantContext::validateIdentity($issuer, $subject);
        } catch (\InvalidArgumentException) {
            throw new AccessDeniedException('Organization unavailable.');
        }

        $role = $this->memberships->findActiveRole($organizationId, $issuer, $subject);
        if ($role === null) {
            throw new AccessDeniedException('Organization unavailable.');
        }

        return new TenantContext($organizationId, $issuer, $subject, $role);
    }

    public function requireConnectionManagement(string $organizationId, string $issuer, string $subject): TenantContext
    {
        $context = $this->requireMembership($organizationId, $issuer, $subject);
        if (!$context->role->canManageConnections()) {
            throw new AccessDeniedException('Insufficient organization permissions.');
        }

        return $context;
    }
}
