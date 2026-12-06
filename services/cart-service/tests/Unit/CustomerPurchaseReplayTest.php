<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Cart\Infrastructure\CustomerPurchaseConsumer;
use App\Shared\Contract\Commerce\CustomerPurchaseRecorded;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class CustomerPurchaseReplayTest extends TestCase
{
    private const PRODUCT = '00000000-0000-4000-8000-000000000001';

    private function event(): CustomerPurchaseRecorded
    {
        return new CustomerPurchaseRecorded(
            '00000000-0000-4000-8000-000000000002',
            str_repeat('a',64), 'EUR', 1000,
            '2026-01-01T10:00:00Z', '2026-01-01T10:01:00Z',
            [['id'=>self::PRODUCT,'quantity'=>2]]
        );
    }

    private function connection(): Connection
    {
        $db=$this->createMock(Connection::class);
        $db->method('transactional')->willReturnCallback(static fn(callable $work)=>$work($db));
        return $db;
    }

    public function testDuplicatePurchaseNeverTouchesCart(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('executeStatement')
            ->with(self::stringContains('INSERT IGNORE INTO customer_purchases'),self::isType('array'))
            ->willReturn(0);
        $db->expects(self::never())->method('fetchAssociative');
        (new CustomerPurchaseConsumer($db))($this->event());
    }

    public function testPurchaseDoesNotSubtractFromCartChangedAtOrderCreation(): void
    {
        $db=$this->connection();
        $db->expects(self::once())->method('executeStatement')->willReturn(1);
        $db->expects(self::once())->method('fetchAssociative')
            ->with(self::stringContains('FOR UPDATE'),[str_repeat('a',64)])
            ->willReturn(['items'=>json_encode([['id'=>self::PRODUCT,'quantity'=>5]]),'updated_at'=>'2026-01-01 10:00:00.000000']);
        (new CustomerPurchaseConsumer($db))($this->event());
    }

    public function testFirstDeliveryUpdatesQuantityAndReplayDoesNot(): void
    {
        $db=$this->connection();
        $calls=0;
        $db->expects(self::exactly(3))->method('executeStatement')->willReturnCallback(
            static function(string $sql,array $params)use(&$calls):int{
                ++$calls;
                if($calls===2){
                    self::assertStringContainsString('version=version+1',$sql);
                    self::assertSame([['id'=>self::PRODUCT,'quantity'=>3]],json_decode($params[0],true));
                    self::assertSame(1,$params[1]);
                    self::assertSame(str_repeat('a',64),$params[2]);
                    return 1;
                }
                self::assertStringContainsString('INSERT IGNORE INTO customer_purchases',$sql);
                return $calls===1?1:0;
            }
        );
        $db->expects(self::once())->method('fetchAssociative')->willReturn([
            'items'=>json_encode([['id'=>self::PRODUCT,'quantity'=>5]]),
            'updated_at'=>'2026-01-01 09:59:00.000000',
        ]);
        $consumer=new CustomerPurchaseConsumer($db);
        $consumer($this->event());
        $consumer($this->event());
    }
}
