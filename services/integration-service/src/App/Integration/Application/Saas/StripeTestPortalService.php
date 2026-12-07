<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class StripeTestPortalService
{
    public function __construct(
        private Connection $db,
        private StripeTestGateway $gateway,
        private StripeCheckoutParameters $parameters,
    ) {}

    // Internal only. Identity must originate from verified OIDC claims.
    // Owners retain access to billing even when their subscription has expired.
    public function start(string $organizationId, string $issuer, string $subject): string
    {
        TenantContext::validateIdentity($issuer, $subject);
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Billing access denied.');
        }
        $customer = $this->authorizedCustomer($organizationId, $issuer, $subject);
        $remote = $this->gateway->retrieveCustomer($customer);
        if (($remote['id'] ?? null) !== $customer || ($remote['livemode'] ?? null) !== false
            || ($remote['deleted'] ?? false) !== false) {
            throw new \DomainException('Sandbox customer unavailable.');
        }
        $session = $this->gateway->createPortal($this->parameters->portal($customer));
        $url = StripePortalPolicy::validatedUrl($session, $customer);

        // Recheck authorization after external I/O, before handing out a URL.
        if ($this->authorizedCustomer($organizationId, $issuer, $subject) !== $customer) {
            throw new AccessDeniedException('Billing access denied.');
        }
        return $url;
    }

    private function authorizedCustomer(string $organizationId, string $issuer, string $subject): string
    {
        $customer = $this->db->fetchOne(
            "SELECT c.customer_id FROM saas_stripe_test_customers c JOIN saas_organizations o ON o.id = c.organization_id JOIN saas_memberships m ON m.organization_id = o.id WHERE o.id = ? AND m.issuer = ? AND m.subject = ? AND m.role = 'owner' AND o.status IN ('pending', 'active', 'suspended')",
            [$organizationId, $issuer, $subject],
        );
        if (!is_string($customer) || !preg_match('/^cus_[A-Za-z0-9_]{1,187}$/D', $customer)) {
            throw new AccessDeniedException('Billing access denied.');
        }
        return $customer;
    }
}
