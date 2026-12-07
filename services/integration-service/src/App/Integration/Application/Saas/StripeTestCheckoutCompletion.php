<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class StripeTestCheckoutCompletion
{
    public function __construct(
        private Connection $db,
        private StripeTestGateway $gateway,
        private StripeTestSubscriptionPolicy $policy,
        private StripeSandboxConfig $config,
        private BillingEventRegistry $events,
    ) {}

    // Internal only. Accept events from the signature verifier, never browser data.
    public function completeVerifiedEvent(array $event): bool
    {
        if (($event['livemode'] ?? null) !== false || ($event['type'] ?? null) !== 'checkout.session.completed') {
            throw new \InvalidArgumentException('Expected sandbox checkout completion.');
        }
        $target = StripeReconciliationTarget::fromVerifiedEvent($event);
        $sessionId = $event['data']['object']['id'] ?? null;
        if ($target === null || !is_string($sessionId) || !preg_match('/^cs_test_[A-Za-z0-9_]{1,183}$/D', $sessionId)) {
            throw new \DomainException('Checkout identifiers unavailable.');
        }
        $attempt = $this->db->fetchAssociative('SELECT id, organization_id, customer_id, session_id, plan, price_id FROM saas_stripe_test_checkouts WHERE session_id = ?', [$sessionId]);
        if (!$attempt) {
            throw new \DomainException('Checkout reservation unavailable; retry after session recording.');
        }
        $observed = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $session = $this->gateway->retrieveCheckout($sessionId);
        StripeCheckoutCompletionPolicy::assertMatches($session, $attempt, $target, $sessionId);
        $remote = $this->gateway->retrieveSubscription($target->subscriptionId);
        $row = $this->policy->normalize($remote, $target, $observed);
        $plan = Plan::tryFrom($attempt['plan']);
        if ($plan === null || $row['plan'] !== $plan->value || $attempt['price_id'] !== $this->config->priceFor($plan)) {
            throw new \DomainException('Checkout plan mismatch.');
        }

        return $this->events->processOnce('stripe', false, $event['id'], $event['type'], function () use ($attempt, $session, $target, $sessionId, $row, $observed): void {
            $org = $attempt['organization_id'];
            if ($this->db->fetchOne('SELECT id FROM saas_organizations WHERE id = ? FOR UPDATE', [$org]) !== $org) {
                throw new \DomainException('Organization unavailable.');
            }
            $currentAttempt = $this->db->fetchAssociative('SELECT id, organization_id, customer_id, session_id, plan, price_id FROM saas_stripe_test_checkouts WHERE organization_id = ? FOR UPDATE', [$org]);
            if (!$currentAttempt || $currentAttempt !== $attempt) {
                throw new \DomainException('Checkout reservation changed.');
            }
            StripeCheckoutCompletionPolicy::assertMatches($session, $currentAttempt, $target, $sessionId);
            if ($this->db->fetchOne('SELECT customer_id FROM saas_stripe_test_customers WHERE organization_id = ? FOR UPDATE', [$org]) !== $target->customerId) {
                throw new \DomainException('Customer binding mismatch.');
            }
            $current = $this->db->fetchAssociative('SELECT subscription_id FROM saas_stripe_test_subscriptions WHERE organization_id = ? FOR UPDATE', [$org]);
            if ($current) {
                if ($current['subscription_id'] !== $target->subscriptionId) {
                    throw new \DomainException('A different subscription is already bound.');
                }
                // A repeated completion must not overwrite subsequent reconciliation.
                return;
            }
            $this->db->insert('saas_stripe_test_subscriptions', $row + [
                'organization_id'=>$org,
                'observation_started_at'=>$observed->format('Y-m-d H:i:s.u'),
            ]);
        });
    }
}
