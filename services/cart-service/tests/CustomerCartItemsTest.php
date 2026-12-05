<?php
declare(strict_types=1);
namespace Tests;
use App\Cart\Domain\CustomerCartItems;
use PHPUnit\Framework\TestCase;
final class CustomerCartItemsTest extends TestCase {
 public function testEmpty():void{self::assertSame([],CustomerCartItems::validate([]));}
 public function testOnlyCanonicalFields():void{self::assertSame([['id'=>'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa','quantity'=>2]],CustomerCartItems::validate([['id'=>'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa','quantity'=>2,'cents'=>1]]));}
 public function testInvalidQuantity():void{$this->expectException(\InvalidArgumentException::class);CustomerCartItems::validate([['id'=>'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa','quantity'=>100]]);}
}
