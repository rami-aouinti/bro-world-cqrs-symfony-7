<?php
declare(strict_types=1);
namespace Tests;
use App\Procurement\Domain\PurchaseOrder;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { PurchaseOrder::transition('draft','ordered'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); PurchaseOrder::transition('draft','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); PurchaseOrder::validate([]); }
}
