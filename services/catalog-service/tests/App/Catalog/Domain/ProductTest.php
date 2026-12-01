<?php

declare(strict_types=1);

namespace Tests\App\Catalog\Domain;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ValueObject\{Money, ProductStatus};
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class ProductTest extends TestCase
{
    public function testLifecycleAndReplay(): void
    {
        $product = Product::create(Uuid::uuid4()->toString(), 'Laptop', new Money(10000, 'EUR'));
        self::assertSame(ProductStatus::Draft, $product->status());
        $product->changePrice(new Money(12000, 'EUR'));
        $product->publish();
        $product->archive();
        $replayed = new Product();
        $replayed->initializeState($product->getUncommittedEvents());
        self::assertSame(ProductStatus::Archived, $replayed->status());
        self::assertSame(12000, $replayed->price()->cents);
        self::assertSame($product->getAggregateRootId(), $replayed->getAggregateRootId());
    }

    public function testArchivedProductCannotChange(): void
    {
        $product = Product::create(Uuid::uuid4()->toString(), 'Laptop', new Money(10000, 'EUR'));
        $product->archive();
        $this->expectException(\InvalidArgumentException::class);
        $product->changePrice(new Money(12000, 'EUR'));
    }

    public function testNegativePriceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money(-1, 'EUR');
    }
}
