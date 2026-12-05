<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\Campaign;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testSchedule():void {
        $data=Campaign::validate(['name'=>'Winter','discount_basis_points'=>2000,'starts_at'=>'2026-12-05T10:00:00Z','ends_at'=>'2026-12-06T10:00:00Z']);
        self::assertFalse(Campaign::visible($data,'2026-12-05T09:59:59Z'));
        self::assertTrue(Campaign::visible($data,'2026-12-05T10:00:00Z'));
        self::assertFalse(Campaign::visible($data,'2026-12-06T10:00:00Z'));
    }
    public function testInvalidSchedule():void {
        $this->expectException(\InvalidArgumentException::class);
        Campaign::validate(['name'=>'Winter','discount_basis_points'=>2000,'starts_at'=>'2026-12-06T10:00:00Z','ends_at'=>'2026-12-05T10:00:00Z']);
    }
    public function testCampaignTargetValidation():void {
        $id='00000000-0000-4000-8000-000000000001';
        $data=Campaign::validate(['name'=>'Winter','discount_basis_points'=>1000,'product_ids'=>[$id,$id],'priority'=>10,'translations'=>['de'=>['name'=>'Winteraktion']]]);
        self::assertSame([$id],$data['product_ids']);
        self::assertSame(10,$data['priority']);
        self::assertSame('Winteraktion',$data['translations']['de']['name']);
    }
    public function testRejectsInvalidTarget():void {
        $this->expectException(\InvalidArgumentException::class);
        Campaign::validate(['name'=>'Winter','discount_basis_points'=>1000,'product_ids'=>['bad']]);
    }
    public function testTransition():void { Campaign::transition('draft','active'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Campaign::transition('draft','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Campaign::validate([]); }
}
