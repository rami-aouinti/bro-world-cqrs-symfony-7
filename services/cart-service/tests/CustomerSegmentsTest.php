<?php
declare(strict_types=1);
namespace Tests;
use App\Cart\Infrastructure\CustomerSegments;
use PHPUnit\Framework\TestCase;
final class CustomerSegmentsTest extends TestCase {
 public function testCriteriaUseBoundThreshold():void{self::assertSame(['gross_minor>=?',[50000]],CustomerSegments::criteria('vip',90,50000,'EUR'));}
 public function testReturning():void{self::assertSame(['order_count>=2',[]],CustomerSegments::criteria('returning',90,50000,'EUR'));}
 public function testUnknownSegmentRejected():void{$this->expectException(\InvalidArgumentException::class);CustomerSegments::criteria('arbitrary',90,50000,'EUR');}
 public function testCurrencyRejected():void{$this->expectException(\InvalidArgumentException::class);CustomerSegments::criteria('all',90,50000,'XYZ');}
}
