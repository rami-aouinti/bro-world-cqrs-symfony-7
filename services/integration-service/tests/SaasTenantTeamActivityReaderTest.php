<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\TenantTeamActivityReader;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantTeamActivityReaderTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    public function testUnauthorizedIdentityCannotReadActivity(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(false);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantTeamActivityReader($db))->recent(self::ORG,'issuer','other',new \DateTimeImmutable());
    }

    public function testReadsAreScopedAndInvitationExpiresAtBoundary(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(self::ORG);
        $db->expects(self::exactly(2))->method('fetchAllAssociative')->willReturnCallback(static function(string $sql,array $params):array {
            self::assertSame([self::ORG,'issuer','owner'],$params);
            self::assertStringContainsString("actor.role='owner'",$sql);
            self::assertStringNotContainsString('token_hash',$sql);
            self::assertStringNotContainsString('target_subject',$sql);
            return str_contains($sql,'saas_team_invitations')?[['id'=>'demo','role'=>'member','created_at'=>'2026-12-06 01:00:00','expires_at'=>'2026-12-07 01:00:00','accepted_at'=>null,'revoked_at'=>null]]:[];
        });
        $result=(new TenantTeamActivityReader($db))->recent(self::ORG,'issuer','owner',new \DateTimeImmutable('2026-12-07T01:00:00Z'));
        self::assertSame('expired',$result['invitations'][0]['status']);
        self::assertTrue($result['read_only']);
    }
}
