<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{TenantMemberDirectory,TenantMembershipManager};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantMemberDirectoryTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const MEMBER='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';

    public function testNonOwnerCannotListMembers(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantMemberDirectory($db,new TenantMembershipManager($db)))->list(self::ORG,'issuer','other');
    }

    public function testListOnlySelectsPublicFields(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains('SELECT m.member_id AS id,m.role,m.created_at'),[self::ORG,'issuer','owner'])->willReturn(array_fill(0,51,['id'=>self::MEMBER,'role'=>'member','created_at'=>'2026-12-07 01:00:00']));
        $result=(new TenantMemberDirectory($db,new TenantMembershipManager($db)))->list(self::ORG,'issuer','owner');
        self::assertCount(50,$result['items']);
        self::assertSame(50,$result['next_offset']);
    }

    public function testForeignMemberReferenceCannotBeMutated(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->expects(self::once())->method('fetchAssociative')->with(self::stringContains('organization_id=? AND member_id=? FOR UPDATE'),[self::ORG,self::MEMBER])->willReturn(false);
        $db->expects(self::never())->method('delete');
        $this->expectException(AccessDeniedException::class);
        (new TenantMemberDirectory($db,new TenantMembershipManager($db)))->mutate(self::ORG,'issuer','owner',self::MEMBER,null,new \DateTimeImmutable());
    }
}
