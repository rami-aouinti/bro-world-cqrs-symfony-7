<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged, ProductPublished, ProductArchived};
use App\Catalog\Domain\ValueObject\{Money, ProductStatus};
use Broadway\EventSourcing\EventSourcedAggregateRoot;
use Ramsey\Uuid\Uuid;

final class Product extends EventSourcedAggregateRoot
{
    private string $id;
    private string $name;
    private Money $price;
    private ProductStatus $status;

    public static function create(string $id, string $name, Money $price): self
    {
        $id = Uuid::fromString($id)->toString();
        $name = trim($name);
        if ($name === '' || strlen($name) > 255) {
            throw new \InvalidArgumentException('Product name must contain 1 to 255 bytes.');
        }
        $product = new self();
        $product->apply(new ProductCreated($id, $name, $price->cents, $price->currency));
        return $product;
    }

    public function changePrice(Money $price): void
    {
        $this->assertMutable();
        if ($price->currency !== $this->price->currency) {
            throw new \InvalidArgumentException('Currency cannot change.');
        }
        if ($price->cents !== $this->price->cents) {
            $this->apply(new ProductPriceChanged($this->id, $price->cents, $price->currency));
        }
    }

    public function publish(): void
    {
        if ($this->status !== ProductStatus::Draft) {
            throw new \InvalidArgumentException('Only draft products can be published.');
        }
        $this->apply(new ProductPublished($this->id));
    }

    public function archive(): void
    {
        $this->assertMutable();
        $this->apply(new ProductArchived($this->id));
    }

    private function assertMutable(): void
    {
        if ($this->status === ProductStatus::Archived) {
            throw new \InvalidArgumentException('Archived products cannot be changed.');
        }
    }

    protected function applyProductCreated(ProductCreated $event): void
    {
        $this->id = $event->id;
        $this->name = $event->name;
        $this->price = new Money($event->cents, $event->currency);
        $this->status = ProductStatus::Draft;
    }

    protected function applyProductPriceChanged(ProductPriceChanged $event): void
    {
        $this->price = new Money($event->cents, $event->currency);
    }

    protected function applyProductPublished(ProductPublished $event): void
    {
        $this->status = ProductStatus::Published;
    }

    protected function applyProductArchived(ProductArchived $event): void
    {
        $this->status = ProductStatus::Archived;
    }

    public function getAggregateRootId(): string { return $this->id; }
    public function status(): ProductStatus { return $this->status; }
    public function price(): Money { return $this->price; }
}
