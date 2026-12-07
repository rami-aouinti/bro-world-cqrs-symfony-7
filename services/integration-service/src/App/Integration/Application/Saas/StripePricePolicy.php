<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

final class StripePricePolicy
{
    public static function assertMatches(array $price, string $expectedId, Plan $plan): void
    {
        if (($price['id'] ?? null) !== $expectedId
            || ($price['livemode'] ?? null) !== false
            || ($price['active'] ?? null) !== true
            || ($price['currency'] ?? null) !== 'eur'
            || ($price['unit_amount'] ?? null) !== $plan->monthlyPriceInCents()
            || ($price['type'] ?? null) !== 'recurring'
            || ($price['billing_scheme'] ?? null) !== 'per_unit'
            || ($price['recurring']['interval'] ?? null) !== 'month'
            || ($price['recurring']['interval_count'] ?? null) !== 1
            || ($price['recurring']['usage_type'] ?? null) !== 'licensed') {
            throw new \DomainException('Stripe price does not match the commercial plan.');
        }
    }
}
