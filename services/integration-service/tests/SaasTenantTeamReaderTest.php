<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\TenantTeamReader;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantTeamReaderTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    public function testSummaryScopesActorAndTenant(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')->with(self::stringContains("actor.role IN ('owner','admin')"),[self::ORG,'issuer','owner'])->willReturn([['role'=>'owner','total'=>'1'],['role'=>'viewer','total'=>'3']]);
        self::assertSame(['roles'=>['owner'=>1,'admin'=>0,'member'=>0,'viewer'=>3],'total'=>4,'read_only'=>true],(new TenantTeamReader($db))->summary(self::ORG,'issuer','owner'));
    }

    public function testUnauthorizedActorIsDenied(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchAllAssociative')->willReturn([]);
        $this->expectException(AccessDeniedException::class);
        (new TenantTeamReader($db))->summary(self::ORG,'issuer','outsider');
    }

    public function testInvalidTenantDoesNotQueryDatabase(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $this->expectException(AccessDeniedException::class);
        (new TenantTeamReader($db))->summary('invalid','issuer','owner');
    }
}
