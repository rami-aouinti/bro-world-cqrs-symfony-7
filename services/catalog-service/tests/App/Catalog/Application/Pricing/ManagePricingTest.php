<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Application\Pricing;

use App\Catalog\Application\Pricing\ManagePricing;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class ManagePricingTest extends TestCase
{
    public function testBestNonStackablePromotionIsDeterministic(): void
    {
        $service = new ManagePricing($this->createMock(Connection::class));
        $product = ['id'=>'p','cents'=>10000,'currency'=>'EUR'];
        $rule = ['name'=>'Sale','kind'=>'percent','amount'=>30,'currency'=>'EUR','ends_at'=>'2026-12-31 00:00:00'];
        $rules = [
            ['id'=>'z']+$rule,
            ['id'=>'a']+$rule,
            ['id'=>'b','amount'=>10]+$rule,
            ['id'=>'c','currency'=>'USD','amount'=>90]+$rule,
            ['id'=>'d','kind'=>'fixed','amount'=>10000]+$rule,
        ];
        foreach ([$rules,array_reverse($rules)] as $ordered) {
            $result = $service->applyPromotions($product,$ordered);
            self::assertSame(7000,$result['cents']);
            self::assertSame(10000,$result['base_cents']);
            self::assertSame(3000,$result['discount_cents']);
            self::assertSame('a',$result['promotion']['id']);
        }
    }

    public function testNoDiscountPreservesBasePrice(): void
    {
        $service = new ManagePricing($this->createMock(Connection::class));
        $result = $service->applyPromotions(['id'=>'p','cents'=>1000,'currency'=>'EUR'],[]);
        self::assertSame(1000,$result['cents']);
        self::assertSame(0,$result['discount_cents']);
        self::assertNull($result['promotion']);
    }
}
