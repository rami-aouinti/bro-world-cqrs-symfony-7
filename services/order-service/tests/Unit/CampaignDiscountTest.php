<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\CampaignDiscount;
use PHPUnit\Framework\TestCase;
final class CampaignDiscountTest extends TestCase
{
    public function testTargetedDiscountDoesNotStackWithCatalogPrice():void {
        $rule=['id'=>'a','version'=>1,'name'=>'Winter','currency'=>'EUR','discount_basis_points'=>2000,'category_ids'=>['x']];
        $lines=[['id'=>'1','cents'=>1000,'quantity'=>2,'category_ids'=>['x']],['id'=>'2','cents'=>1000,'quantity'=>1,'category_ids'=>['x'],'discounted'=>true],['id'=>'3','cents'=>500,'quantity'=>1]];
        self::assertSame(400,CampaignDiscount::select([$rule],$lines,'EUR',3500,'2026-12-05T00:00:00Z')['discount_cents']);
    }
    public function testFixedAndCap():void {
        $rule=['id'=>'a','version'=>1,'name'=>'Winter','currency'=>'EUR','discount_kind'=>'fixed','fixed_minor'=>900,'maximum_discount_minor'=>300];
        $line=[['id'=>'1','cents'=>500,'quantity'=>1]];
        self::assertSame(300,CampaignDiscount::select([$rule],$line,'EUR',500,'2026-12-05T00:00:00Z')['discount_cents']);
    }
    public function testCustomerSegments():void {
        $rule=['id'=>'a','version'=>1,'name'=>'Winter','currency'=>'EUR','discount_basis_points'=>2000,'customer_segment'=>'new'];
        $lines=[['id'=>'1','cents'=>1000,'quantity'=>1]];
        self::assertNotNull(CampaignDiscount::select([$rule],$lines,'EUR',1000,'2026-12-05T00:00:00Z',false));
        self::assertNull(CampaignDiscount::select([$rule],$lines,'EUR',1000,'2026-12-05T00:00:00Z',true));
        self::assertNull(CampaignDiscount::select([$rule],$lines,'EUR',1000,'2026-12-05T00:00:00Z'));
        self::assertNotNull(CampaignDiscount::select([array_replace($rule,['customer_segment'=>'returning'])],$lines,'EUR',1000,'2026-12-05T00:00:00Z',true));
    }
    public function testPriorityAndExpiry():void {
        $rule=['id'=>'a','version'=>1,'name'=>'Winter','currency'=>'EUR','discount_basis_points'=>2000];
        $line=[['id'=>'1','cents'=>1000,'quantity'=>1]];
        self::assertSame('b',CampaignDiscount::select([$rule,array_replace($rule,['id'=>'b','priority'=>10,'discount_basis_points'=>1000])],$line,'EUR',1000,'2026-12-05T00:00:00Z')['campaign_id']);
        self::assertNull(CampaignDiscount::select([array_replace($rule,['ends_at'=>'2026-12-05T00:00:00Z'])],$line,'EUR',1000,'2026-12-05T00:00:00Z'));
    }
}
