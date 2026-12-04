<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\Campaign;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { Campaign::transition('draft','active'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Campaign::transition('draft','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Campaign::validate([]); }
}
