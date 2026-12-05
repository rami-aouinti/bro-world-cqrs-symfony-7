<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Commerce\MultiGiftAllocation;
use PHPUnit\Framework\TestCase;

final class MultiGiftAllocationTest extends TestCase
{
    public function testAllocationIsDeterministic():void
    {
        self::assertSame(['cards'=>['a'=>3000,'b'=>2000],'gift_cents'=>5000,'external_cents'=>0],MultiGiftAllocation::reserve(['b'=>4000,'a'=>3000],5000));
    }
    public function testPartialCoverage():void
    {
        self::assertSame(['cards'=>['a'=>1000,'b'=>2000],'gift_cents'=>3000,'external_cents'=>7000],MultiGiftAllocation::reserve(['a'=>1000,'b'=>2000],10000));
    }
    public function testRefundUsesOnlyUnusedOriginalAllocation():void
    {
        self::assertSame(['a'=>500,'b'=>1500],MultiGiftAllocation::refund(['b'=>2000,'a'=>3000],['a'=>2500],2000));
    }
    public function testOverRefundRejected():void
    {
        $this->expectException(\DomainException::class);
        MultiGiftAllocation::refund(['a'=>1000],['a'=>900],101);
    }
    public function testDuplicateCodeRejected():void
    {
        $this->expectException(\InvalidArgumentException::class);
        MultiGiftAllocation::hashes([str_repeat('a',64),str_repeat('a',64)]);
    }
    public function testMoreThanFiveCardsRejected():void
    {
        $this->expectException(\InvalidArgumentException::class);
        MultiGiftAllocation::reserve(['a'=>1,'b'=>1,'c'=>1,'d'=>1,'e'=>1,'f'=>1],6);
    }
}
