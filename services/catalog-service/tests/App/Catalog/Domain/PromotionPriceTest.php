<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Domain\PromotionPrice;
use PHPUnit\Framework\TestCase;
final class PromotionPriceTest extends TestCase {
 public function testRoundingAndFloor():void{
  self::assertSame(901,PromotionPrice::calculate(1001,'percent',10));
  self::assertSame(700,PromotionPrice::calculate(1000,'fixed',300));
  self::assertSame(1,PromotionPrice::calculate(10,'fixed',50));
  self::assertSame(PHP_INT_MAX-intdiv(PHP_INT_MAX,100)*99-intdiv((PHP_INT_MAX%100)*99,100),PromotionPrice::calculate(PHP_INT_MAX,'percent',99));
 }
 public function testInvalidDiscount():void{$this->expectException(\InvalidArgumentException::class);PromotionPrice::calculate(100,'percent',100);}
}
