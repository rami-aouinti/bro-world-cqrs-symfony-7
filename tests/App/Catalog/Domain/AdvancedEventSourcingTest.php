<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged};
use App\Catalog\Domain\ValueObject\Money;
use Broadway\Domain\DomainEventStream;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class AdvancedEventSourcingTest extends TestCase
{
    public function testSnapshotTailAndNextPlayhead(): void
    {
        $id = Uuid::uuid4()->toString();
        $product = Product::create($id, 'Laptop', new Money(100, 'EUR'));
        $product->changePrice(new Money(200, 'EUR'));
        $snapshot = $product->snapshotState();
        $initial = iterator_to_array($product->getUncommittedEvents());
        $product->publish();
        $tail = $product->getUncommittedEvents();
        $restored = Product::fromSnapshot($snapshot);
        $restored->initializeState($tail);
        $full = new Product();
        $full->initializeState(new DomainEventStream([...$initial, ...iterator_to_array($tail)]));
        self::assertSame($full->snapshotState(), $restored->snapshotState());
        self::assertCount(0, iterator_to_array($restored->getUncommittedEvents()));
        $restored->changePrice(new Money(300, 'EUR'));
        $new = iterator_to_array($restored->getUncommittedEvents());
        self::assertSame(3, $new[0]->getPlayhead());
    }

    public function testLegacyPayloadUpcastAndRoundTrip(): void
    {
        $id = Uuid::uuid4()->toString();
        $legacy = ['id' => $id, 'name' => 'Laptop', 'cents' => 100, 'currency' => 'EUR'];
        $created = ProductCreated::deserialize($legacy);
        self::assertSame(2, $created->serialize()['schema_version']);
        self::assertEquals($created, ProductCreated::deserialize($created->serialize()));
        $changed = ProductPriceChanged::deserialize(['id' => $id, 'cents' => 200, 'currency' => 'EUR']);
        self::assertEquals($changed, ProductPriceChanged::deserialize($changed->serialize()));
    }

    public function testUnknownVersionRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ProductCreated::deserialize(['schema_version' => 99]);
    }

    public function testGapRejected(): void
    {
        $product = Product::create(Uuid::uuid4()->toString(), 'Laptop', new Money(100, 'EUR'));
        $restored = Product::fromSnapshot($product->snapshotState());
        $product->getUncommittedEvents();
        $product->publish();
        $product->getUncommittedEvents();
        $product->archive();
        $this->expectException(\RuntimeException::class);
        $restored->initializeState($product->getUncommittedEvents());
    }
}
