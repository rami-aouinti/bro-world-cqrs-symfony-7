<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Event\ProductLifecycleChanged;
use App\Catalog\Domain\Exception\ProductStateConflict;
use App\Catalog\Domain\ValueObject\{Money,Sku,ProductDescription,ProductStatus};
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
final class LifecycleRegressionTest extends TestCase {
 private function product():Product{
  $p=Product::create(Uuid::uuid4()->toString(),'QA product',new Money(1000,'EUR'),false);
  $p->changeDetails(new Sku('QA-001'),new ProductDescription('A complete product description'));
  return $p;
 }
 public function testRejectAndResubmit():void{
  $p=$this->product();$actor=str_repeat('a',64);
  foreach(['submit','reject','submit','approve','revise'] as $action)$p->transition($action,$actor,'QA');
  self::assertSame(ProductStatus::Draft,$p->status());
 }
 public function testReviewedPriceCannotChange():void{
  $p=$this->product();$p->transition('submit',str_repeat('a',64),'QA');
  $this->expectException(ProductStateConflict::class);$p->changePrice(new Money(2000,'EUR'));
 }
 public function testEventSerialization():void{
  $event=new ProductLifecycleChanged(Uuid::uuid4()->toString(),'draft','in_review',str_repeat('b',64),'QA');
  self::assertSame($event->serialize(),ProductLifecycleChanged::deserialize($event->serialize())->serialize());
 }
 public function testSnapshotContinuation():void{
  $p=$this->product();$p->transition('submit',str_repeat('a',64),'QA');
  $restored=Product::fromSnapshot($p->snapshotState());$version=$p->getPlayhead();
  $restored->transition('approve',str_repeat('a',64),'QA');
  self::assertSame($version+1,$restored->getPlayhead());
  $tail=iterator_to_array($restored->getUncommittedEvents());
  self::assertCount(1,$tail);
  self::assertInstanceOf(ProductLifecycleChanged::class,$tail[0]->getPayload());
  self::assertSame($version+1,$tail[0]->getPlayhead());
  self::assertSame(ProductStatus::Approved,$restored->status());
  $replayed=Product::fromSnapshot($p->snapshotState());
  $replayed->initializeState(new \Broadway\Domain\DomainEventStream($tail));
  self::assertSame(ProductStatus::Approved,$replayed->status());
  self::assertSame($restored->snapshotState(),$replayed->snapshotState());
 }
}
