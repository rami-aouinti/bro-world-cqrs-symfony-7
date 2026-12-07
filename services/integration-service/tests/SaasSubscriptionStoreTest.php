<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\Plan;
use App\Integration\Application\Saas\SubscriptionStore;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaasSubscriptionStoreTest extends TestCase
{
    public static function rows(): iterable
    {
        yield 'active' => [['plan'=>'starter','status'=>'active','access_until'=>'2027-01-01 00:00:00'], Plan::Starter];
        yield 'trial' => [['plan'=>'professional','status'=>'trialing','access_until'=>'2027-01-01 00:00:00'], Plan::Professional];
        yield 'expired' => [['plan'=>'starter','status'=>'active','access_until'=>'2026-12-07 00:00:00'], null];
        yield 'past due' => [['plan'=>'starter','status'=>'past_due','access_until'=>'2027-01-01 00:00:00'], null];
        yield 'invalid date' => [['plan'=>'starter','status'=>'active','access_until'=>'2027-02-31 00:00:00'], null];
        yield 'unknown plan' => [['plan'=>'unknown','status'=>'active','access_until'=>'2027-01-01 00:00:00'], null];
        yield 'unknown status' => [['plan'=>'starter','status'=>'unknown','access_until'=>'2027-01-01 00:00:00'], null];
        yield 'missing subscription' => [false, null];
    }

    #[DataProvider('rows')]
    public function testEligibility(array|false $row, ?Plan $expected): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAssociative')->with(
            self::stringContains("o.status = 'active'"), ['tenant-a']
        )->willReturn($row);
        self::assertSame($expected, (new SubscriptionStore($db))->findEligiblePlan('tenant-a', new \DateTimeImmutable('2026-12-07T00:00:00Z')));
    }
}
