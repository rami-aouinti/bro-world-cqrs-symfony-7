<?php
declare(strict_types=1);
namespace Tests;
use App\Loyalty\Domain\Reward;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { Reward::transition('available','redeemed'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Reward::transition('available','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Reward::validate([]); }
}
