<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\ConnectorRegistry;
use App\Integration\Application\Saas\TenantConnectorMarketplace;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantConnectorMarketplaceTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';

    public function testMarketplaceUsesRegistryAndDisablesCustomerExecution(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchOne')->with(self::stringContains('o.id=? AND m.issuer=? AND m.subject=?'),[self::ORG,'issuer','subject'])->willReturn('owner');
        $registry=new ConnectorRegistry();
        $result=(new TenantConnectorMarketplace($db,$registry))->catalog(self::ORG,'issuer','subject');
        self::assertTrue($result['read_only']);
        self::assertSame(array_keys($registry->all()),array_column($result['items'],'id'));
        foreach ($result['items'] as $item) {
            self::assertFalse($item['can_configure']);
            self::assertFalse($item['can_synchronize']);
            self::assertSame('preview',$item['customer_status']);
        }
    }

    public function testForeignOrganizationCannotAccessMarketplace(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('fetchOne')->willReturn(false);
        $this->expectException(AccessDeniedException::class);
        (new TenantConnectorMarketplace($db,new ConnectorRegistry()))->catalog(self::ORG,'issuer','other');
    }

    public function testInvalidOrganizationDoesNotQueryDatabase(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchOne');
        $this->expectException(AccessDeniedException::class);
        (new TenantConnectorMarketplace($db,new ConnectorRegistry()))->catalog('invalid','issuer','subject');
    }
}
