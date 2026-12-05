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
    public function testTransition():void { Campaign::transition('draft','active'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Campaign::transition('draft','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Campaign::validate([]); }
}
