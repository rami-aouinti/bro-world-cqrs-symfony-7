<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class BillingEventRegistry
{
    public function __construct(private Connection $db) {}

    // Accept only events already authenticated by the provider adapter.
    // The callback must perform database-only work on the same connection.
    // An exception rolls back both the event receipt and business changes.
    public function processOnce(string $provider, bool $liveMode, string $eventId, string $eventType, \Closure $apply): bool
    {
        if ($provider !== 'stripe'
            || !preg_match('/^evt_[A-Za-z0-9_]{1,187}$/D', $eventId)
            || !preg_match('/^[a-z][a-z0-9_.]{0,127}$/D', $eventType)) {
            throw new \InvalidArgumentException('Invalid billing event.');
        }
        if ($this->db->isTransactionActive()) {
            throw new \LogicException('Billing event requires its own transaction.');
        }

        return $this->db->transactional(function () use ($provider, $liveMode, $eventId, $eventType, $apply): bool {
            $key = ['provider' => $provider, 'live_mode' => (int) $liveMode, 'event_id' => $eventId];
            try {
                $this->db->insert('saas_billing_events', $key + [
                    'event_type' => $eventType, 'received_at' => gmdate('Y-m-d H:i:s'),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                $existing = $this->db->fetchAssociative(
                    'SELECT event_type, processed_at FROM saas_billing_events WHERE provider = ? AND live_mode = ? AND event_id = ? FOR UPDATE',
                    [$provider, (int) $liveMode, $eventId],
                );
                if (!$existing || $existing['event_type'] !== $eventType || $existing['processed_at'] === null) {
                    throw $exception;
                }
                return false;
            }
            $apply();
            $this->db->update('saas_billing_events', ['processed_at' => gmdate('Y-m-d H:i:s')], $key);
            return true;
        });
    }
}
