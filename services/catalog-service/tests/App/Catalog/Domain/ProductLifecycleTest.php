<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ValueObject\{Money,Sku,ProductDescription,ProductStatus};
use App\Catalog\Domain\Exception\ProductStateConflict;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
final class ProductLifecycleTest extends TestCase {
 public function testReviewAndReplay():void{
  $p=Product::create(Uuid::uuid4()->toString(),'Test product',new Money(1000,'EUR'),false);
  $p->changeDetails(new Sku('TEST-123'),new ProductDescription('A complete product description.'));
  $actor=str_repeat('a',64);
  foreach(['submit','approve','publish','suspend','resume'] as $action)$p->transition($action,$actor,'Test transition');
  self::assertSame(ProductStatus::Published,$p->status());
  $replay=new Product();$replay->initializeState($p->getUncommittedEvents());
  self::assertSame($p->snapshotState(),$replay->snapshotState());
  self::assertSame(ProductStatus::Published,Product::fromSnapshot($p->snapshotState())->status());
 }
 public function testCannotApproveDraft():void{
  $p=Product::create(Uuid::uuid4()->toString(),'Test product',new Money(1000,'EUR'),false);
  $this->expectException(ProductStateConflict::class);$p->transition('approve',str_repeat('a',64),'Test');
 }
}
