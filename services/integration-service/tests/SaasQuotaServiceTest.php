<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{ConnectionQuotaExceeded, EntitlementService, MembershipRepository, QuotaService, SubscriptionStore, TenantAccessGuard};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class SaasQuotaServiceTest extends TestCase
{
    public function testFullStarterQuotaPreventsCreation(): void
    {
        $org = 'f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
        $db = $this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('transactional')->willReturnCallback(static fn (callable $fn) => $fn($db));
        $db->method('fetchOne')->willReturnCallback(static function (string $sql) use ($org) {
            if (str_contains($sql, 'FOR UPDATE')) return $org;
            if (str_contains($sql, 'COUNT(*)')) return '1';
            return 'owner';
        });
        $db->method('fetchAssociative')->willReturn([
            'plan'=>'starter', 'status'=>'active', 'access_until'=>'2099-01-01 00:00:00',
        ]);
        $db->expects(self::never())->method('insert');
        $service = new QuotaService($db, new EntitlementService(new TenantAccessGuard(new MembershipRepository($db)), new SubscriptionStore($db)));
        $this->expectException(ConnectionQuotaExceeded::class);
        $service->withConnectionSlot($org, 'https://auth.example.test', 'subject', static function (): array {
            self::fail('Creation must not run when quota is exhausted.');
        });
    }
}
