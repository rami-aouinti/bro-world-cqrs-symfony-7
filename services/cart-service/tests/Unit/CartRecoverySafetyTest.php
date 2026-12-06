<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Cart\Infrastructure\CartRecovery;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class CartRecoverySafetyTest extends TestCase
{
    private array $environment = [];

    protected function setUp(): void
    {
        foreach (['CART_RECOVERY_ENABLED','CART_RECOVERY_ORIGIN','CART_RECOVERY_DELAY_MINUTES'] as $name) {
            $this->environment[$name] = getenv($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $name=>$value) {
            putenv($value===false?$name:$name.'='.$value);
        }
    }

    public function testDisabledRecoveryDoesNotAccessDatabase(): void
    {
        putenv('CART_RECOVERY_ENABLED=0');
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchOne');
        $db->expects(self::never())->method('fetchAllAssociative');
        $recovery=new CartRecovery($db);
        self::assertSame(0,$recovery->run());
        self::assertFalse($recovery->eligible('test','test@example.invalid'));
    }

    public function testNoConsentSkipsCandidateDiscoveryButChecksExistingDeliveries(): void
    {
        putenv('CART_RECOVERY_ENABLED=1');
        putenv('CART_RECOVERY_ORIGIN=https://example.invalid');
        $db=$this->createMock(Connection::class);
        $db->expects(self::exactly(3))->method('fetchOne')->willReturnCallback(
            static fn(string $sql)=>match($sql){
                "SELECT GET_LOCK('cart-recovery',0)"=>1,
                'SELECT 1 FROM cart_recovery_consents WHERE enabled=1 LIMIT 1'=>false,
                "SELECT RELEASE_LOCK('cart-recovery')"=>1,
                default=>throw new \LogicException('Unexpected query')
            }
        );
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('d.next_attempt_at<=UTC_TIMESTAMP(6)'))->willReturn([]);
        $db->expects(self::never())->method('executeStatement');
        self::assertSame(0,(new CartRecovery($db))->run());
    }

    public function testConsentRequiresExplicitBoolean(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new CartRecovery($db))->setConsent(str_repeat('a',64),'test@example.invalid',['enabled'=>'true']);
    }

    public function testOptInRequiresValidEmail(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $this->expectException(\InvalidArgumentException::class);
        (new CartRecovery($db))->setConsent(str_repeat('a',64),null,['enabled'=>true]);
    }
}
