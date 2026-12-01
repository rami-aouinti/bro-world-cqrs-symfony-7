<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure;

use App\Shared\Infrastructure\Bus\AsyncEvent\MessengerAsyncEventBus;
use Broadway\EventStore\EventStore;
use Doctrine\DBAL\Connection;
final class InventoryRelay
{
    public function __construct(private readonly Connection $connection,private readonly EventStore $eventStore,private readonly MessengerAsyncEventBus $bus) {}
    public function publishOne(): bool
    {
        return $this->connection->transactional(function (): bool {
            $r=$this->connection->fetchAssociative('SELECT * FROM inventory_outbox WHERE published_at IS NULL ORDER BY id LIMIT 1 FOR UPDATE');
            if ($r===false) { return false; }
            foreach ($this->eventStore->loadFromPlayhead($r['aggregate_id'],(int)$r['playhead']) as $m) {
                if ($m->getPlayhead() !== (int)$r['playhead']) { break; }
                $this->bus->handle($m);
                $this->connection->executeStatement('UPDATE inventory_outbox SET published_at=CURRENT_TIMESTAMP(6) WHERE id=?',[$r['id']]);
                return true;
            }
            throw new \RuntimeException('Missing inventory event.');
        });
    }
}
