<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{TenantMembershipManager,TenantRole};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantMembershipManagerTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    private function database(array $reads): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        $db->method('fetchOne')->willReturnOnConsecutiveCalls(...$reads);
        return $db;
    }

    public function testOwnerCannotBeRemoved(): void
    {
        $db=$this->database([self::ORG,'owner','owner']);
        $db->expects(self::never())->method('delete');
        $db->expects(self::never())->method('insert');
        $this->expectException(AccessDeniedException::class);
        (new TenantMembershipManager($db))->remove(self::ORG,'issuer','owner','issuer','owner',new \DateTimeImmutable());
    }

    public function testAdminCannotChangeRoles(): void
    {
        $db=$this->database([self::ORG,'admin']);
        $db->expects(self::never())->method('update');
        $this->expectException(AccessDeniedException::class);
        (new TenantMembershipManager($db))->changeRole(self::ORG,'issuer','admin','issuer','member',TenantRole::Viewer,new \DateTimeImmutable());
    }

    public function testChangeRoleIsTenantScopedAndAudited(): void
    {
        $db=$this->database([self::ORG,'owner','member']);
        $db->expects(self::once())->method('update')->with('saas_memberships',['role'=>'viewer'],['organization_id'=>self::ORG,'issuer'=>'issuer','subject'=>'member','role'=>'member'])->willReturn(1);
        $db->expects(self::once())->method('insert')->with('saas_membership_audit',self::callback(static fn(array $row)=>$row['organization_id']===self::ORG&&$row['previous_role']==='member'&&$row['next_role']==='viewer'&&$row['action']==='member.role_changed'))->willReturn(1);
        self::assertTrue((new TenantMembershipManager($db))->changeRole(self::ORG,'issuer','owner','issuer','member',TenantRole::Viewer,new \DateTimeImmutable()));
    }

    public function testRemovingMemberRevokesPendingInvitationsAndAudits(): void
    {
        $db=$this->database([self::ORG,'owner','admin']);
        $db->expects(self::once())->method('delete')->with('saas_memberships',['organization_id'=>self::ORG,'issuer'=>'issuer','subject'=>'admin','role'=>'admin'])->willReturn(1);
        $db->expects(self::once())->method('executeStatement')->with(self::stringContains('organization_id=? AND target_issuer=? AND target_subject=?'),['2026-12-07 01:00:00',self::ORG,'issuer','admin'])->willReturn(1);
        $db->expects(self::once())->method('insert')->with('saas_membership_audit',self::callback(static fn(array $row)=>$row['action']==='member.removed'&&$row['next_role']===null))->willReturn(1);
        self::assertTrue((new TenantMembershipManager($db))->remove(self::ORG,'issuer','owner','issuer','admin',new \DateTimeImmutable('2026-12-07T01:00:00Z')));
    }

    public function testOwnershipCannotBeGrantedThroughRoleChanges(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new TenantMembershipManager($db))->changeRole(self::ORG,'issuer','owner','issuer','member',TenantRole::Owner,new \DateTimeImmutable());
    }
}
