<?php
declare(strict_types=1);
namespace Tests;
use App\Cart\Domain\Cart;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { Cart::transition('open','abandoned'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Cart::transition('open','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Cart::validate([]); }
}
