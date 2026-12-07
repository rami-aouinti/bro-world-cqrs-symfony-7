<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\MembershipRepository;
use App\Integration\Application\Saas\SubscriptionStore;
use App\Integration\Application\Saas\TenantAccessGuard;
use App\Integration\Application\Saas\TenantConnectionReader;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantConnectionReaderTest extends TestCase
{
    private const ORG = 'f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const RESOURCE = 'b7ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    public function testMissingMembershipDeniesBeforeResourceLookup(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->willReturn(false);
        $db->expects(self::never())->method('fetchAssociative');
        $this->expectException(AccessDeniedException::class);
        $this->reader($db)->find(self::ORG, 'https://auth.example.test', 'subject', self::RESOURCE, new \DateTimeImmutable('2026-12-07T00:00:00Z'));
    }

    public function testLookupUsesAuthorizedOrganizationAndResource(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->willReturn('viewer');
        $db->expects(self::exactly(2))->method('fetchAssociative')->willReturnCallback(
            function (string $sql, array $params): array|false {
                if (str_contains($sql, 'saas_subscriptions')) {
                    self::assertSame([self::ORG], $params);
                    return ['plan'=>'starter','status'=>'active','access_until'=>'2027-01-01 00:00:00'];
                }
                self::assertStringContainsString('t.organization_id = ? AND c.id = ?', $sql);
                self::assertSame([self::ORG, self::RESOURCE], $params);
                self::assertStringNotContainsString('credentials', $sql);
                return false;
            }
        );
        self::assertNull($this->reader($db)->find(self::ORG, 'https://auth.example.test', 'subject', self::RESOURCE, new \DateTimeImmutable('2026-12-07T00:00:00Z')));
    }

    private function reader(Connection $db): TenantConnectionReader
    {
        return new TenantConnectionReader($db, new TenantAccessGuard(new MembershipRepository($db)), new SubscriptionStore($db));
    }
}
