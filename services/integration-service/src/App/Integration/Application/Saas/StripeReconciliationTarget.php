<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

// Extract identifiers only. Signed event snapshots are not authoritative
// subscription state; fetch current state from Stripe before granting access.
final readonly class StripeReconciliationTarget
{
    private function __construct(public string $customerId, public string $subscriptionId) {}

    public static function fromVerifiedEvent(array $event): ?self
    {
        $type = $event['type'] ?? null;
        $object = $event['data']['object'] ?? [];
        if (!is_array($object)) {
            throw new \InvalidArgumentException('Invalid event object.');
        }
        $subscription = match ($type) {
            'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted' => $object['id'] ?? null,
            'checkout.session.completed', 'invoice.paid', 'invoice.payment_failed' => $object['subscription'] ?? null,
            default => null,
        };
        if ($subscription === null) {
            return null;
        }
        $customer = $object['customer'] ?? null;
        if (!is_string($customer) || !preg_match('/^cus_[A-Za-z0-9_]{1,187}$/D', $customer)
            || !is_string($subscription) || !preg_match('/^sub_[A-Za-z0-9_]{1,187}$/D', $subscription)) {
            throw new \InvalidArgumentException('Invalid reconciliation identifiers.');
        }
        return new self($customer, $subscription);
    }
}
