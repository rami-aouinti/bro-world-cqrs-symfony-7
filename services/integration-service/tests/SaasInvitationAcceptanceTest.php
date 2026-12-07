<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{TenantInvitationManager,TeamInvitationToken};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasInvitationAcceptanceTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const INV='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';

    private function db(): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $fn)=>$fn());
        return $db;
    }

    public function testAcceptanceBindsTokenToAuthenticatedIdentity(): void
    {
        $db=$this->db();
        $token=TeamInvitationToken::issue();
        $db->method('fetchOne')->willReturnOnConsecutiveCalls(self::ORG,false);
        $db->expects(self::once())->method('fetchAssociative')->with(self::stringContains('target_issuer=? AND target_subject=? AND accepted_at IS NULL AND revoked_at IS NULL AND expires_at>? FOR UPDATE'),[self::ORG,hash('sha256',$token),'issuer','recipient','2026-12-07 01:00:00'])->willReturn(['id'=>self::INV,'role'=>'member']);
        $db->expects(self::once())->method('insert')->with('saas_memberships',self::callback(static function(array $row):bool { $id=$row['member_id']??null; unset($row['member_id']); return is_string($id)&&\Ramsey\Uuid\Uuid::isValid($id)&&$row===['organization_id'=>self::ORG,'issuer'=>'issuer','subject'=>'recipient','role'=>'member','created_at'=>'2026-12-07 01:00:00']; }))->willReturn(1);
        $db->expects(self::once())->method('executeStatement')->with(self::stringContains('SET accepted_at=?'),['2026-12-07 01:00:00',self::INV,self::ORG])->willReturn(1);
        (new TenantInvitationManager($db))->accept(self::ORG,'issuer','recipient',$token,new \DateTimeImmutable('2026-12-07T01:00:00Z'));
    }

    public function testUnavailableInvitationCannotInsertMembership(): void
    {
        $db=$this->db();
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->method('fetchAssociative')->willReturn(false);
        $db->expects(self::never())->method('insert');
        $db->expects(self::never())->method('executeStatement');
        $this->expectException(AccessDeniedException::class);
        (new TenantInvitationManager($db))->accept(self::ORG,'issuer','other',TeamInvitationToken::issue(),new \DateTimeImmutable());
    }

    public function testNonOwnerCannotRevoke(): void
    {
        $db=$this->db();
        $db->method('fetchOne')->willReturnOnConsecutiveCalls(self::ORG,'admin');
        $db->expects(self::never())->method('executeStatement');
        $this->expectException(AccessDeniedException::class);
        (new TenantInvitationManager($db))->revoke(self::ORG,'issuer','admin',self::INV,new \DateTimeImmutable());
    }
}
