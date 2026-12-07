<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;

final readonly class StripeTestSubscriptionReconciler
{
    public function __construct(
        private Connection $db,
        private StripeTestGateway $gateway,
        private StripeTestSubscriptionPolicy $policy,
        private BillingEventRegistry $events,
    ) {}

    // Internal sandbox workflow. The event must come from the signature verifier.
    // No production subscription or entitlement table is modified.
    public function reconcileVerifiedEvent(array $event): bool
    {
        if (($event['livemode'] ?? null) !== false) {
            throw new \InvalidArgumentException('Expected sandbox event.');
        }
        $target = StripeReconciliationTarget::fromVerifiedEvent($event);
        if ($target === null) {
            return false;
        }
        // Capture the observation start before I/O, at microsecond precision.
        $observed = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $remote = $this->gateway->retrieveSubscription($target->subscriptionId);
        $row = $this->policy->normalize($remote, $target, $observed);

        return $this->events->processOnce('stripe', false, $event['id'], $event['type'], function () use ($target, $row, $observed): void {
            $org = $this->db->fetchOne('SELECT organization_id FROM saas_stripe_test_customers WHERE customer_id = ?', [$target->customerId]);
            if (!is_string($org)) {
                throw new \DomainException('Unknown sandbox customer.');
            }
            $locked = $this->db->fetchOne('SELECT id FROM saas_organizations WHERE id = ? FOR UPDATE', [$org]);
            if ($locked !== $org) {
                throw new \DomainException('Organization unavailable.');
            }
            $bound = $this->db->fetchOne('SELECT customer_id FROM saas_stripe_test_customers WHERE organization_id = ?', [$org]);
            if ($bound !== $target->customerId) {
                throw new \DomainException('Customer binding changed.');
            }
            $current = $this->db->fetchAssociative('SELECT subscription_id, observation_started_at FROM saas_stripe_test_subscriptions WHERE organization_id = ?', [$org]);
            if ($current && $current['subscription_id'] !== $target->subscriptionId) {
                throw new \DomainException('Subscription binding mismatch.');
            }
            $stamp = $observed->format('Y-m-d H:i:s.u');
            if ($current && strcmp($current['observation_started_at'], $stamp) >= 0) {
                return;
            }
            if (!$current) {
                $attempt = $this->db->fetchAssociative('SELECT session_id, plan FROM saas_stripe_test_checkouts WHERE organization_id = ? AND customer_id = ?', [$org, $target->customerId]);
                // A stored checkout session is necessary, but not sufficient
                // to prove subscription ownership. Initial binding is handled
                // by the separately verified checkout completion workflow.
                if (!$attempt || !is_string($attempt['session_id'])) {
                    throw new \DomainException('No verified checkout reservation.');
                }
                throw new \DomainException('Initial subscription binding requires verified checkout completion.');
            }
            $this->db->update('saas_stripe_test_subscriptions', $row + ['observation_started_at'=>$stamp], ['organization_id'=>$org]);
        });
    }
}
