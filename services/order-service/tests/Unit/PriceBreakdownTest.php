<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\PriceBreakdown;
use PHPUnit\Framework\TestCase;
final class PriceBreakdownTest extends TestCase
{
 public function testCatalogTierAndOrderDiscountsAreNotDoubleCounted():void
 {
  $line=PriceBreakdown::line(['cents'=>800,'base_cents'=>1000,'promotion'=>['id'=>'a','name'=>'Sale'],'price_tiers'=>[['min_quantity'=>2,'cents'=>700]]],2)+['quantity'=>2];
  self::assertSame(700,$line['cents']);
  self::assertSame(400,$line['catalog_discount_cents']);
  self::assertSame(200,$line['tier_discount_cents']);
  $summary=PriceBreakdown::summarize([$line],1300);
  self::assertSame(2000,$summary['base_subtotal_cents']);
  self::assertSame(600,$summary['product_discount_cents']);
  self::assertSame(100,$summary['order_discount_cents']);
  self::assertSame(700,$summary['total_discount_cents']);
 }
 public function testChangedPriceIsRejected():void
 {
  PriceBreakdown::assertExpected(['cents'=>1000,'currency'=>'EUR'],1000,'EUR');
  $this->expectException(\InvalidArgumentException::class);
  PriceBreakdown::assertExpected(['cents'=>1000,'currency'=>'EUR'],1200,'EUR');
 }
 public function testLegacyOrderDoesNotInventDiscountSplit():void
 {
  $summary=PriceBreakdown::summarize([['cents'=>800,'base_cents'=>1000,'quantity'=>1]],800);
  self::assertNull($summary['catalog_discount_cents']);
  self::assertSame(200,$summary['total_discount_cents']);
 }
}
