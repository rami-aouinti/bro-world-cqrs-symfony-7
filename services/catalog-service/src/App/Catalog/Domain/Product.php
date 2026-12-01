<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged, ProductPublished, ProductArchived, ProductDetailsChanged, ProductLifecycleChanged};
use App\Catalog\Domain\ValueObject\{Money, ProductStatus, Sku, ProductDescription};
use App\Catalog\Domain\Specification\PublishableProduct;
use Broadway\EventSourcing\EventSourcedAggregateRoot;
use Ramsey\Uuid\Uuid;

final class Product extends EventSourcedAggregateRoot
{
    // Broadway's internal playhead starts at -1; restored snapshots supply an offset.
    private int $snapshotOffset = 0;
    private string $id;
    private string $name;
    private Money $price;
    private ProductStatus $status;
    private ?string $sku = null;
    private ?string $description = null;
    private bool $legacy = true;

    public static function create(string $id, string $name, Money $price, bool $legacy = true): self
    {
        $id = Uuid::fromString($id)->toString();
        $name = trim($name);
        if ($name === '' || strlen($name) > 255) {
            throw new \InvalidArgumentException('Product name must contain 1 to 255 bytes.');
        }
        $product = new self();
        $product->apply(new ProductCreated($id, $name, $price->cents, $price->currency, $legacy));
        return $product;
    }

    public function changePrice(Money $price): void
    {
        $this->assertEditable();
        if ($price->currency !== $this->price->currency) {
            throw new \InvalidArgumentException('Currency cannot change.');
        }
        if ($price->cents !== $this->price->cents) {
            $this->apply(new ProductPriceChanged($this->id, $price->cents, $price->currency));
        }
    }

    public function publish(): void
    {
        (new PublishableProduct())->assertSatisfied($this->status, $this->sku, $this->description, $this->legacy);
        $this->apply(new ProductPublished($this->id));
    }

    public function transition(string $action, string $actor, string $reason): void
    {
        if (strlen($actor)!==64 || mb_strlen($reason)>500 || trim($reason)==='') throw new \InvalidArgumentException('A reason is required (1-500 characters).');
        $target = match ($action) {
            'submit' => $this->status===ProductStatus::Draft ? ProductStatus::InReview : null,
            'approve' => $this->status===ProductStatus::InReview ? ProductStatus::Approved : null,
            'reject' => $this->status===ProductStatus::InReview ? ProductStatus::Draft : null,
            'publish' => $this->status===ProductStatus::Approved ? ProductStatus::Published : null,
            'suspend' => $this->status===ProductStatus::Published ? ProductStatus::Suspended : null,
            'resume' => $this->status===ProductStatus::Suspended ? ProductStatus::Published : null,
            'revise' => in_array($this->status,[ProductStatus::Approved,ProductStatus::Suspended],true) ? ProductStatus::Draft : null,
            default => null,
        };
        if ($target===null) throw new \App\Catalog\Domain\Exception\ProductStateConflict('Invalid lifecycle transition.');
        if (in_array($target,[ProductStatus::InReview,ProductStatus::Approved,ProductStatus::Published],true) && ($this->sku===null || $this->description===null)) throw new \App\Catalog\Domain\Exception\ProductStateConflict('SKU and description required.');
        $this->apply(new ProductLifecycleChanged($this->id,$this->status->value,$target->value,$actor,trim($reason)));
    }

    protected function applyProductLifecycleChanged(ProductLifecycleChanged $event):void
    {
        $this->status=ProductStatus::from($event->to);
    }

    public function changeDetails(Sku $sku, ProductDescription $description): void
    {
        $this->assertEditable();
        if ($this->sku !== $sku->value || $this->description !== $description->value) {
            $this->apply(new ProductDetailsChanged($this->id, $sku->value, $description->value));
        }
    }

    protected function applyProductDetailsChanged(ProductDetailsChanged $event): void
    {
        $this->sku = $event->sku;
        $this->description = $event->description;
    }

    public function archive(): void
    {
        $this->assertMutable();
        $this->apply(new ProductArchived($this->id));
    }

    private function assertEditable():void
    {
        $this->assertMutable();
        if (in_array($this->status,[ProductStatus::InReview,ProductStatus::Approved],true)) throw new \App\Catalog\Domain\Exception\ProductStateConflict('Return product to draft before editing reviewed fields.');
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
        $this->legacy = $event->legacy;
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

    public function snapshotState(): array
    {
        return ['schema_version' => 2, 'id' => $this->id, 'name' => $this->name,
            'cents' => $this->price->cents, 'currency' => $this->price->currency,
            'sku' => $this->sku, 'description' => $this->description, 'legacy' => $this->legacy,
            'status' => $this->status->value, 'playhead' => $this->getPlayhead()];
    }

    public static function fromSnapshot(array $state): self
    {
        if (!in_array($state['schema_version'] ?? null, [1, 2], true) || !is_int($state['playhead']) || $state['playhead'] < 0) {
            throw new \InvalidArgumentException('Unsupported snapshot.');
        }
        $product = new self();
        $product->id = Uuid::fromString($state['id'])->toString();
        $product->name = $state['name'];
        $product->price = new Money($state['cents'], $state['currency']);
        $product->status = ProductStatus::from($state['status']);
        $product->sku = $state['sku'] ?? null;
        $product->description = $state['description'] ?? null;
        $product->legacy = $state['legacy'] ?? true;
        $product->snapshotOffset = $state['playhead'] + 1;
        return $product;
    }

    public function getPlayhead(): int
    {
        return parent::getPlayhead() + $this->snapshotOffset;
    }

    public function initializeState(\Broadway\Domain\DomainEventStream $stream): void
    {
        foreach ($stream as $message) {
            if ($message->getPlayhead() !== $this->getPlayhead() + 1) {
                throw new \RuntimeException('Non-contiguous product event stream.');
            }
            if (!($message->getPayload() instanceof ProductCreated
                || $message->getPayload() instanceof ProductPriceChanged
                || $message->getPayload() instanceof ProductPublished
                || $message->getPayload() instanceof ProductArchived
                || $message->getPayload() instanceof ProductDetailsChanged
                || $message->getPayload() instanceof ProductLifecycleChanged)) {
                throw new \InvalidArgumentException('Not a product stream.');
            }
            if ($message->getPlayhead() === 0 && !$message->getPayload() instanceof ProductCreated) {
                throw new \RuntimeException('Product stream must start with ProductCreated.');
            }
            parent::initializeState(new \Broadway\Domain\DomainEventStream([$message]));
        }
    }

    public function getUncommittedEvents(): \Broadway\Domain\DomainEventStream
    {
        $stream = parent::getUncommittedEvents();
        if ($this->snapshotOffset === 0) {
            return $stream;
        }
        $messages = [];
        foreach ($stream as $message) {
            $messages[] = new \Broadway\Domain\DomainMessage(
                $message->getId(), $message->getPlayhead() + $this->snapshotOffset,
                $message->getMetadata(), $message->getPayload(), $message->getRecordedOn()
            );
        }
        return new \Broadway\Domain\DomainEventStream($messages);
    }

    public function getAggregateRootId(): string { return $this->id; }
    public function status(): ProductStatus { return $this->status; }
    public function price(): Money { return $this->price; }
}
