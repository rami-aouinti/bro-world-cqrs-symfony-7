<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Commerce\CampaignRedemptions;
use App\Commerce\Coupons;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class OrderCampaignPerformanceTest extends TestCase
{
    private function campaign(array $overrides=[]): array
    {
        return $overrides+[
            'campaign_id'=>'00000000-0000-4000-8000-000000000001',
            'discount_cents'=>200,'max_uses'=>0,'per_customer'=>0,'budget_minor'=>0,
        ];
    }

    public function testUnlimitedCampaignSkipsClaimsQueryInPreview(): void
    {
        $db=$this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        $db->expects(self::never())->method('executeStatement');
        $db->expects(self::never())->method('fetchOne');
        $rule=$this->campaign();
        self::assertSame($rule,(new CampaignRedemptions($db))->choose([$rule],str_repeat('a',64),false));
    }

    public function testUnlimitedCampaignKeepsClaimLock(): void
    {
        $db=$this->createMock(Connection::class);
        $rule=$this->campaign();
        $db->expects(self::once())->method('executeStatement')
            ->with(self::stringContains('order_campaign_locks'),[$rule['campaign_id']])->willReturn(1);
        $db->expects(self::once())->method('fetchOne')
            ->with(self::stringContains('FOR UPDATE'),[$rule['campaign_id']])->willReturn($rule['campaign_id']);
        $db->expects(self::never())->method('fetchAllAssociative');
        self::assertSame($rule,(new CampaignRedemptions($db))->choose([$rule],str_repeat('a',64)));
    }

    public function testLimitedCampaignStillRejectsExhaustedBudget(): void
    {
        $db=$this->createMock(Connection::class);
        $rule=$this->campaign(['budget_minor'=>250]);
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('released_at IS NULL'),[$rule['campaign_id']])
            ->willReturn([['owner_hash'=>str_repeat('b',64),'discount_cents'=>100]]);
        self::assertNull((new CampaignRedemptions($db))->choose([$rule],str_repeat('a',64),false));
    }

    public function testCouponPreviewUsesSingleUsageAggregate(): void
    {
        $owner=str_repeat('a',64);
        $db=$this->createMock(Connection::class);
        $calls=0;
        $db->expects(self::exactly(2))->method('fetchAssociative')->willReturnCallback(
            static function(string $sql,array $params)use(&$calls,$owner):array{
                if(++$calls===1){
                    self::assertSame(['SAVE10'],$params);
                    return ['active'=>1,'currency'=>'EUR','starts_at'=>'2000-01-01 00:00:00',
                        'ends_at'=>'2099-01-01 00:00:00','minimum_cents'=>0,'max_uses'=>100,
                        'per_customer'=>1,'eligible_products'=>'[]','kind'=>'percent','amount'=>10];
                }
                self::assertStringContainsString('SUM(owner_hash=?)',$sql);
                self::assertSame([$owner,'SAVE10'],$params);
                return ['total_uses'=>5,'customer_uses'=>0];
            }
        );
        $db->expects(self::never())->method('fetchOne');
        $db->expects(self::never())->method('insert');
        self::assertSame(100,(new Coupons($db))->preview('SAVE10',$owner,'EUR',[
            ['id'=>'00000000-0000-4000-8000-000000000002','discounted'=>false,'cents'=>1000,'quantity'=>1],
        ],1000));
    }
}
