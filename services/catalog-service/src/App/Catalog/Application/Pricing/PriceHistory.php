<?php
declare(strict_types=1);
namespace App\Catalog\Application\Pricing;

use App\Catalog\Domain\Event\{ProductCreated, ProductPriceChanged};
use Broadway\EventStore\EventStore;

final readonly class PriceHistory
{
    public function __construct(private EventStore $eventStore) {}

    /** Authoritative base-price history, independent of snapshots and projections. */
    public function forProduct(string $id): array
    {
        $items = [];
        foreach ($this->eventStore->load($id) as $message) {
            $event = $message->getPayload();
            if (!$event instanceof ProductCreated && !$event instanceof ProductPriceChanged) {
                continue;
            }
            $items[] = [
                'version' => $message->getPlayhead(),
                'recorded_on' => $message->getRecordedOn()->toString(),
                'cents' => $event->cents,
                'currency' => $event->currency,
            ];
        }
        return $items;
    }
}
