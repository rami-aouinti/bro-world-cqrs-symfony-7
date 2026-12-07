<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class StripeTestCheckoutService
{
    public function __construct(
        private StripeCheckoutStore $store,
        private StripeCheckoutParameters $parameters,
        private StripeTestGateway $gateway,
    ) {}

    // Internal only; the identity must originate from verified OIDC claims.
    public function start(string $organizationId, string $issuer, string $subject, Plan $plan): string
    {
        $attempt = $this->store->reserve($organizationId, $issuer, $subject, $plan);
        $customer = $this->gateway->retrieveCustomer($attempt['customer_id']);
        if (($customer['id'] ?? null) !== $attempt['customer_id']
            || ($customer['livemode'] ?? null) !== false
            || ($customer['deleted'] ?? false) !== false) {
            throw new \DomainException('Invalid Stripe customer.');
        }
        StripePricePolicy::assertMatches($this->gateway->retrievePrice($attempt['price_id']), $attempt['price_id'], $plan);
        if ($attempt['session_id'] !== null) {
            $session = $this->gateway->retrieveCheckout($attempt['session_id']);
        } else {
            // Stripe may remove idempotency keys after 24 hours. Never blindly
            // retry an unresolved old reservation: require operator reconciliation.
            $created = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $attempt['created_at'], new \DateTimeZone('UTC'));
            if (!$created || $created->getTimestamp() < time() - 23 * 3600) {
                throw new \DomainException('Checkout reservation requires reconciliation.');
            }
            $session = $this->gateway->createCheckout(
                $this->parameters->build($organizationId, $plan, $attempt['customer_id']),
                'saas-test-checkout-'.$attempt['id'],
            );
        }
        $id = $session['id'] ?? null;
        if (!is_string($id) || !str_starts_with($id, 'cs_test_')
            || ($session['livemode'] ?? null) !== false
            || ($session['customer'] ?? null) !== $attempt['customer_id']
            || ($session['client_reference_id'] ?? null) !== $organizationId
            || ($session['mode'] ?? null) !== 'subscription'
            || ($attempt['session_id'] !== null && $id !== $attempt['session_id'])) {
            throw new \DomainException('Stripe checkout does not match reservation.');
        }
        $this->store->recordVerifiedSession($organizationId, $attempt['id'], $id);
        $url = $session['url'] ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        if (($session['status'] ?? null) !== 'open' || !$parts
            || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== 'checkout.stripe.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new \DomainException('Checkout is not available; reconcile the reservation.');
        }
        return $url;
    }
}
