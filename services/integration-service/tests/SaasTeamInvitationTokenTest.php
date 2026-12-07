<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{TeamInvitationToken,TenantRole};
use PHPUnit\Framework\TestCase;

final class SaasTeamInvitationTokenTest extends TestCase
{
    public function testTokensAreRandomAndStoredAsDigests(): void
    {
        $a=TeamInvitationToken::issue();
        $b=TeamInvitationToken::issue();
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D',$a);
        self::assertNotSame($a,$b);
        self::assertNotSame($a,TeamInvitationToken::digest($a));
        self::assertSame(hash('sha256',$a),TeamInvitationToken::digest($a));
    }

    public function testMalformedTokenRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TeamInvitationToken::digest('invalid');
    }

    public function testOwnerCannotBeInvited(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TeamInvitationToken::validateRole(TenantRole::Owner);
    }

    public function testNonOwnerRolesAreSupported(): void
    {
        foreach ([TenantRole::Admin,TenantRole::Member,TenantRole::Viewer] as $role) {
            TeamInvitationToken::validateRole($role);
        }
        self::assertTrue(true);
    }
}
