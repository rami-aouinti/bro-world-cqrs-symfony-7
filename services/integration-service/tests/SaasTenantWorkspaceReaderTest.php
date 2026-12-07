<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\TenantWorkspaceReader;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantWorkspaceReaderTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const ISS='https://auth.example.test/realms/bro-world';

    public function testUnknownMembershipIsDeniedWithoutResourceRead(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAssociative')->with(self::stringContains('m.issuer=? AND m.subject=?'),[self::ORG,self::ISS,'other'])->willReturn(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantWorkspaceReader($db))->workspace(self::ORG,self::ISS,'other',new \DateTimeImmutable('@1796600000'));
    }

    public function testPendingOrganizationCannotReadConnections(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchAssociative')->willReturn(['id'=>self::ORG,'name'=>'Demo','slug'=>'demo','status'=>'pending','role'=>'owner','plan'=>'professional','subscription_status'=>'pending','access_until'=>null]);
        $db->expects(self::never())->method('fetchAllAssociative');
        $row=(new TenantWorkspaceReader($db))->workspace(self::ORG,self::ISS,'owner',new \DateTimeImmutable('@1796600000'));
        self::assertFalse($row['subscription']['eligible']);
        self::assertSame([],$row['connections']);
        self::assertSame(5,$row['limits']['connections']);
        self::assertNull($row['usage']['connections']);
    }

    public function testEligibleResourceReadRequiresTenantAndIdentity(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchAssociative')->willReturnOnConsecutiveCalls(['id'=>self::ORG,'name'=>'Demo','slug'=>'demo','status'=>'active','role'=>'viewer','plan'=>'starter','subscription_status'=>'active','access_until'=>'2027-01-01 00:00:00'],['used'=>'3']);
        $db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains('o.id=? AND m.issuer=? AND m.subject=?'),[self::ORG,self::ISS,'viewer','starter',gmdate('Y-m-d H:i:s',1796600000)])->willReturn([['id'=>'demo-connection','name'=>'Demo']]);
        $row=(new TenantWorkspaceReader($db))->workspace(self::ORG,self::ISS,'viewer',new \DateTimeImmutable('@1796600000'));
        self::assertTrue($row['subscription']['eligible']);
        self::assertCount(1,$row['connections']);
        self::assertSame(['connections'=>3,'remaining_connections'=>0,'products'=>null],$row['usage']);
    }
}
