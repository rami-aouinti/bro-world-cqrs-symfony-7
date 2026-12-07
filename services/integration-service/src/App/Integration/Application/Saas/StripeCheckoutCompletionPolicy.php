<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class StripeCheckoutCompletionPolicy
{
    public static function assertMatches(array $session, array $attempt, StripeReconciliationTarget $target, string $eventSessionId): void
    {
        if (($session['object'] ?? null) !== 'checkout.session'
            || ($session['livemode'] ?? null) !== false
            || ($session['id'] ?? null) !== $eventSessionId
            || !str_starts_with($eventSessionId, 'cs_test_')
            || ($attempt['session_id'] ?? null) !== $eventSessionId
            || ($session['customer'] ?? null) !== $target->customerId
            || ($attempt['customer_id'] ?? null) !== $target->customerId
            || ($session['subscription'] ?? null) !== $target->subscriptionId
            || ($session['client_reference_id'] ?? null) !== ($attempt['organization_id'] ?? null)
            || !is_string($attempt['organization_id'] ?? null)
            || ($session['mode'] ?? null) !== 'subscription'
            || ($session['status'] ?? null) !== 'complete') {
            throw new \DomainException('Checkout completion does not match the reservation.');
        }
    }
}
