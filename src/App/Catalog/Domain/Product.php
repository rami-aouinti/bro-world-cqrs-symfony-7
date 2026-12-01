<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged, ProductPublished, ProductArchived};
use App\Catalog\Domain\ValueObject\{Money, ProductStatus};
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

    public function snapshotState(): array
    {
        return ['schema_version' => 1, 'id' => $this->id, 'name' => $this->name,
            'cents' => $this->price->cents, 'currency' => $this->price->currency,
            'status' => $this->status->value, 'playhead' => $this->getPlayhead()];
    }

    public static function fromSnapshot(array $state): self
    {
        if (($state['schema_version'] ?? null) !== 1 || !is_int($state['playhead']) || $state['playhead'] < 0) {
            throw new \InvalidArgumentException('Unsupported snapshot.');
        }
        $product = new self();
        $product->id = Uuid::fromString($state['id'])->toString();
        $product->name = $state['name'];
        $product->price = new Money($state['cents'], $state['currency']);
        $product->status = ProductStatus::from($state['status']);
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
                || $message->getPayload() instanceof ProductArchived)) {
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
