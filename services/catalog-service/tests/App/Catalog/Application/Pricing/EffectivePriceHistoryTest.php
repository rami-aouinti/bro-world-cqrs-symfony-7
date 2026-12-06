<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Application\Pricing;
use App\Catalog\Application\Pricing\EffectivePriceHistory;
use PHPUnit\Framework\TestCase;
final class EffectivePriceHistoryTest extends TestCase
{
    public function testChangeDetection():void
    {
        $state=['base_cents'=>1000,'effective_cents'=>700,'currency'=>'EUR','promotion_id'=>'a'];
        self::assertTrue(EffectivePriceHistory::same(['base_cents'=>'1000','effective_cents'=>'700']+$state,$state));
        foreach(['base_cents'=>1200,'effective_cents'=>1000,'currency'=>'USD','promotion_id'=>null] as $field=>$value){
            self::assertFalse(EffectivePriceHistory::same($state,array_replace($state,[$field=>$value])));
        }
    }
}
