<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final readonly class StripeTestSubscriptionPolicy
{
    public function __construct(private StripeSandboxConfig $config) {}

    public function normalize(array $subscription, StripeReconciliationTarget $target, \DateTimeImmutable $now): array
    {
        if (($subscription['id'] ?? null) !== $target->subscriptionId
            || ($subscription['customer'] ?? null) !== $target->customerId
            || ($subscription['livemode'] ?? null) !== false
            || ($subscription['object'] ?? null) !== 'subscription') {
            throw new \DomainException('Subscription identity mismatch.');
        }

        $items = $subscription['items']['data'] ?? null;
        if (!is_array($items) || count($items) !== 1 || ($subscription['items']['has_more'] ?? null) !== false
            || ($items[0]['quantity'] ?? null) !== 1 || !is_array($items[0]['price'] ?? null)) {
            throw new \DomainException('Unsupported subscription items.');
        }
        $price = $items[0]['price'];
        $plan = null;
        foreach (Plan::cases() as $candidate) {
            if (($price['id'] ?? null) === $this->config->priceFor($candidate)) {
                $plan = $candidate;
                break;
            }
        }
        if ($plan === null) {
            throw new \DomainException('Unknown subscription price.');
        }
        // Existing subscriptions may retain an archived price. Check all
        // commercial attributes, but do not require it to remain purchasable.
        StripePricePolicy::assertMatches(array_replace($price, ['active'=>true]), $this->config->priceFor($plan), $plan);
        $status = match ($subscription['status'] ?? null) {
            'active' => SubscriptionStatus::Active,
            'trialing' => SubscriptionStatus::Trialing,
            'past_due', 'unpaid', 'paused' => SubscriptionStatus::PastDue,
            'canceled', 'incomplete_expired' => SubscriptionStatus::Canceled,
            'incomplete' => SubscriptionStatus::Pending,
            default => throw new \DomainException('Unknown subscription status.'),
        };
        $end = $subscription['current_period_end'] ?? null;
        if ($status === SubscriptionStatus::Trialing) {
            $trialEnd = $subscription['trial_end'] ?? null;
            $end = is_int($end) && is_int($trialEnd) ? min($end, $trialEnd) : null;
        }
        $until = is_int($end) && $end > 0 && $end <= 253402300799
            ? new \DateTimeImmutable('@'.$end) : null;
        if (!is_bool($subscription['cancel_at_period_end'] ?? null)) {
            throw new \DomainException('Invalid cancellation state.');
        }
        return [
            'subscription_id'=>$target->subscriptionId,
            'plan'=>$plan->value,
            'status'=>$status->value,
            'access_until'=>$status->permitsAccess($until, $now) ? $until->format('Y-m-d H:i:s') : null,
            'cancel_at_period_end'=>(int) $subscription['cancel_at_period_end'],
            'observed_at'=>$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];
    }
}
