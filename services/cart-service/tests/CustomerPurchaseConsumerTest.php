<?php
declare(strict_types=1);
namespace Tests;
use App\Cart\Infrastructure\CustomerPurchaseConsumer;
use PHPUnit\Framework\TestCase;
final class CustomerPurchaseConsumerTest extends TestCase {
 public function testSubtractPreservesOtherProducts():void{
  self::assertSame([['id'=>'a','quantity'=>1],['id'=>'b','quantity'=>2]],CustomerPurchaseConsumer::subtract([['id'=>'a','quantity'=>3],['id'=>'b','quantity'=>2]],[['id'=>'a','quantity'=>2]]));
 }
 public function testFullPurchase():void{self::assertSame([],CustomerPurchaseConsumer::subtract([['id'=>'a','quantity'=>1]],[['id'=>'a','quantity'=>1]]));}
}
