<?php
declare(strict_types=1);

namespace BroWorld\Core\Tracing;

use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;

final class OutboxTrace
{
    public static function observe(?LoggerInterface $logger, ?string $eventId, string $operation, int $start, bool $success): void
    {
        if ($logger === null || $eventId === null || !Uuid::isValid($eventId)) {
            return;
        }
        try {
            $logger->info('BW trace observation', [
                'correlation_id' => $eventId,
                'kind' => 'outbox',
                'operation' => $operation,
                'duration_ms' => (hrtime(true) - $start) / 1e6,
                'success' => $success,
                'correlation_origin' => 'event_id',
            ]);
        } catch (\Throwable) {
            // Observability must not change the durable publication outcome.
        }
    }
}
