<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Reliability;

use App\Shared\Infrastructure\Bus\AsyncEvent\MessengerAsyncEventBus;
use Broadway\Domain\Metadata;
use Broadway\EventStore\EventStore;
use Doctrine\DBAL\Connection;

final class CatalogOutboxRelay
{
    public function __construct(private readonly Connection $connection, private readonly EventStore $eventStore, private readonly MessengerAsyncEventBus $bus) {}

    public function publishOne(): bool
    {
        // Hold one row lock until broker confirmation and SQL update. A crash may
        // cause duplicate delivery but must not mark an unsent message published.
        return $this->connection->transactional(function (): bool {
            $row = $this->connection->fetchAssociative('SELECT * FROM catalog_outbox WHERE published_at IS NULL ORDER BY id LIMIT 1 FOR UPDATE');
            if ($row === false) { return false; }
            $found = false;
            foreach ($this->eventStore->loadFromPlayhead($row['aggregate_id'], (int) $row['playhead']) as $message) {
                if ($message->getPlayhead() !== (int) $row['playhead']) { break; }
                $this->bus->handle($message->andMetadata(new Metadata([
                    'event_id' => $row['event_id'],
                    'correlation_id' => $row['correlation_id'],
                    'causation_id' => $row['causation_id'],
                ])));
                $found = true;
                break;
            }
            if (!$found) { throw new \RuntimeException('Outbox points to missing event.'); }
            $this->connection->executeStatement('UPDATE catalog_outbox SET published_at = CURRENT_TIMESTAMP(6) WHERE id = ?', [$row['id']]);
            return true;
        });
    }
}
