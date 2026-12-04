<?php
declare(strict_types=1);
namespace Tests;
use App\Recommendation\Domain\ProductAssociation;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { ProductAssociation::transition('draft','active'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); ProductAssociation::transition('draft','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); ProductAssociation::validate([]); }
}
