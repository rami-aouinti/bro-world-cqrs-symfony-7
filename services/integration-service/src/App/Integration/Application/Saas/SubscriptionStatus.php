<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Canceled = 'canceled';

    public function permitsAccess(?\DateTimeImmutable $until, \DateTimeImmutable $now): bool
    {
        return ($this === self::Active || $this === self::Trialing)
            && $until !== null && $until > $now;
    }
}
