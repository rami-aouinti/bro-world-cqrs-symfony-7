<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class StripeCheckoutStore
{
    public function __construct(private Connection $db, private StripeSandboxConfig $config) {}

    // Internal operator workflow: call only with a customer ID verified against
    // the configured Stripe test account and a trusted organization association.
    public function bindVerifiedCustomer(string $organizationId, string $customerId): void
    {
        if (!Uuid::isValid($organizationId) || !preg_match('/^cus_[A-Za-z0-9_]{1,187}$/D', $customerId)) {
            throw new \InvalidArgumentException('Invalid customer binding.');
        }
        $this->db->transactional(function () use ($organizationId, $customerId): void {
            $this->lockOrganization($organizationId);
            $existing = $this->db->fetchOne('SELECT customer_id FROM saas_stripe_test_customers WHERE organization_id = ?', [$organizationId]);
            if ($existing === $customerId) {
                return;
            }
            if ($existing !== false) {
                throw new \DomainException('Customer is already bound.');
            }
            $this->db->insert('saas_stripe_test_customers', [
                'organization_id' => $organizationId, 'customer_id' => $customerId, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        });
    }

    // Identity must come from verified OIDC claims. Pending organizations can
    // pay, but only their verified owner can reserve a checkout.
    public function reserve(string $organizationId, string $issuer, string $subject, Plan $plan): array
    {
        TenantContext::validateIdentity($issuer, $subject);
        return $this->db->transactional(function () use ($organizationId, $issuer, $subject, $plan): array {
            $id = $this->lockOrganization($organizationId);
            $role = $this->db->fetchOne('SELECT role FROM saas_memberships WHERE organization_id = ? AND issuer = ? AND subject = ?', [$id, $issuer, $subject]);
            if ($role !== TenantRole::Owner->value) {
                throw new AccessDeniedException('Billing access denied.');
            }
            $subscription = $this->db->fetchAssociative('SELECT status, provider_subscription_id FROM saas_subscriptions WHERE organization_id = ?', [$id]);
            if ($subscription && ($subscription['status'] !== SubscriptionStatus::Pending->value || $subscription['provider_subscription_id'] !== null)) {
                throw new \DomainException('Use subscription management instead of starting another checkout.');
            }
            $customer = $this->db->fetchOne('SELECT customer_id FROM saas_stripe_test_customers WHERE organization_id = ?', [$id]);
            if (!is_string($customer)) {
                throw new \DomainException('Billing customer is not configured.');
            }
            $price = $this->config->priceFor($plan);
            $existing = $this->db->fetchAssociative('SELECT id, organization_id, customer_id, plan, price_id, session_id, created_at FROM saas_stripe_test_checkouts WHERE organization_id = ?', [$id]);
            if ($existing) {
                if ($existing['plan'] !== $plan->value || $existing['price_id'] !== $price || $existing['customer_id'] !== $customer) {
                    throw new \DomainException('An unresolved checkout already exists.');
                }
                return $existing;
            }
            $row = [
                'id' => Uuid::uuid4()->toString(), 'organization_id' => $id,
                'customer_id' => $customer, 'plan' => $plan->value, 'price_id' => $price,
                'session_id' => null, 'created_at' => gmdate('Y-m-d H:i:s'),
            ];
            $this->db->insert('saas_stripe_test_checkouts', $row);
            return $row;
        });
    }

    // Call only after a Stripe response has been verified against the reservation.
    public function recordVerifiedSession(string $organizationId, string $attemptId, string $sessionId): void
    {
        if (!Uuid::isValid($attemptId) || !preg_match('/^cs_test_[A-Za-z0-9_]{1,183}$/D', $sessionId)) {
            throw new \InvalidArgumentException('Invalid test checkout session.');
        }
        $this->db->transactional(function () use ($organizationId, $attemptId, $sessionId): void {
            $id = $this->lockOrganization($organizationId);
            $row = $this->db->fetchAssociative('SELECT session_id FROM saas_stripe_test_checkouts WHERE organization_id = ? AND id = ?', [$id, $attemptId]);
            if (!$row || ($row['session_id'] !== null && $row['session_id'] !== $sessionId)) {
                throw new \DomainException('Checkout reservation mismatch.');
            }
            $this->db->update('saas_stripe_test_checkouts', ['session_id' => $sessionId], ['organization_id' => $id, 'id' => $attemptId]);
        });
    }

    private function lockOrganization(string $organizationId): string
    {
        if (!Uuid::isValid($organizationId)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        $id = $this->db->fetchOne("SELECT id FROM saas_organizations WHERE id = ? AND status IN ('pending', 'active') FOR UPDATE", [$organizationId]);
        if (!is_string($id)) {
            throw new AccessDeniedException('Organization unavailable.');
        }
        return $id;
    }
}
