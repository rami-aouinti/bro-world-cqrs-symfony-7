<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Exception\ProductStateConflict;
use App\Catalog\Domain\ValueObject\{Money, Sku, ProductDescription, ProductStatus};
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class AdvancedCatalogTest extends TestCase
{
    public function testNewProductRequiresDetails(): void
    {
        $product = Product::create(Uuid::uuid4()->toString(), 'Laptop', new Money(100, 'EUR'), false);
        $this->expectException(ProductStateConflict::class);
        $product->publish();
    }
    public function testDetailsSurviveReplayAndSnapshot(): void
    {
        $product = Product::create(Uuid::uuid4()->toString(), 'Laptop', new Money(100, 'EUR'), false);
        $product->changeDetails(new Sku(' lap-01 '), new ProductDescription('A laptop'));
        $product->publish();
        $restored = new Product();
        $restored->initializeState($product->getUncommittedEvents());
        self::assertSame('LAP-01', $restored->snapshotState()['sku']);
        self::assertSame(ProductStatus::Published, $restored->status());
        self::assertSame($restored->snapshotState(), Product::fromSnapshot($restored->snapshotState())->snapshotState());
    }
    public function testLegacySnapshotRemainsReadable(): void
    {
        $id = Uuid::uuid4()->toString();
        $product = Product::fromSnapshot(['schema_version'=>1,'id'=>$id,'name'=>'Laptop','cents'=>100,'currency'=>'EUR','status'=>'draft','playhead'=>0]);
        $product->publish();
        self::assertSame(ProductStatus::Published, $product->status());
    }
    public function testInvalidSku(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Sku('x!');
    }
}
