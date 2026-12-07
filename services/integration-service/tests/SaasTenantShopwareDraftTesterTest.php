<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{EntitlementService,MembershipRepository,SubscriptionStore,TenantAccessGuard,TenantConnectorDraftInput,TenantShopwareDraftTester};
use App\Integration\Domain\Connector\ConnectionTester;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class SaasTenantShopwareDraftTesterTest extends TestCase
{
    private const ORG='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
    private const ID='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10';

    private function service(Connection $db,ConnectionTester $tester,CredentialVault $vault): TenantShopwareDraftTester
    {
        return new TenantShopwareDraftTester($db,new EntitlementService(new TenantAccessGuard(new MembershipRepository($db)),new SubscriptionStore($db)),$vault,new EndpointPolicy('example.com'),$tester);
    }

    private function db(): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->method('fetchOne')->willReturn('owner');
        return $db;
    }

    private function plan(): array
    {
        return ['plan'=>'starter','status'=>'active','access_until'=>'2099-01-01 00:00:00'];
    }

    public function testForeignDraftNeverTriggersRemoteRequest(): void
    {
        $db=$this->db();
        $db->method('fetchAssociative')->willReturnOnConsecutiveCalls($this->plan(),false);
        $tester=$this->createMock(ConnectionTester::class);
        $tester->method('type')->willReturn('shopware');
        $tester->expects(self::never())->method('test');
        $this->expectException(AccessDeniedException::class);
        $this->service($db,$tester,new CredentialVault(str_repeat('a',64)))->test(self::ORG,'issuer','owner',self::ID);
    }

    public function testAuthenticationReturnsOnlySafeStatus(): void
    {
        $db=$this->db();
        $vault=new CredentialVault(str_repeat('a',64));
        $credentials=['client_id'=>'example','client_secret'=>'secret'];
        $endpoint='https://example.com';
        $row=['id'=>self::ID,'organization_id'=>self::ORG,'connector'=>'shopware','endpoint'=>$endpoint,'credentials_ciphertext'=>$vault->encrypt($credentials,TenantConnectorDraftInput::context(self::ORG,self::ID,'shopware',$endpoint))];
        $db->method('fetchAssociative')->willReturnOnConsecutiveCalls($this->plan(),$row,$this->plan());
        $tester=$this->createMock(ConnectionTester::class);
        $tester->method('type')->willReturn('shopware');
        $tester->expects(self::once())->method('test')->with($endpoint,$credentials)->willReturn(true);
        self::assertSame(['id'=>self::ID,'status'=>'authenticated','scope'=>'oauth_token_only','can_synchronize'=>false],$this->service($db,$tester,$vault)->test(self::ORG,'issuer','owner',self::ID));
    }
}
