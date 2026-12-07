<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\SubscriptionStatus;
use PHPUnit\Framework\TestCase;

final class SaasSubscriptionStatusTest extends TestCase
{
    public function testAccessRequiresValidStatusAndFutureExpiry(): void
    {
        $now = new \DateTimeImmutable('2026-12-07T00:00:00Z');
        $future = $now->modify('+1 day');
        foreach (SubscriptionStatus::cases() as $status) {
            self::assertSame(
                in_array($status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing], true),
                $status->permitsAccess($future, $now),
            );
            self::assertFalse($status->permitsAccess(null, $now));
            self::assertFalse($status->permitsAccess($now, $now));
            self::assertFalse($status->permitsAccess($now->modify('-1 second'), $now));
        }
    }
}
