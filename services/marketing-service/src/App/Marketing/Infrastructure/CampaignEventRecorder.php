<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class CampaignEventRecorder
{
    public function __construct(private Connection $db)
    {
    }

    public function record(
        string $id,
        int $version,
        string $status,
        string $actor,
        string $payload,
        string $timestamp
    ): void {
        if (!$this->db->isTransactionActive()) {
            throw new \LogicException('Campaign events require an active transaction');
        }

        $this->db->insert('marketing_records_events', [
            'record_id' => $id,
            'version' => $version,
            'status' => $status,
            'actor_hash' => hash('sha256', $actor),
            'payload' => $payload,
            'created_at' => $timestamp,
        ]);

        $eventId = Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            'bro-world:enterprise:marketing:' . $id . ':' . $version
        )->toString();

        $this->db->insert('enterprise_outbox', [
            'event_id' => $eventId,
            'record_id' => $id,
            'version' => $version,
            'status' => $status,
            'created_at' => $timestamp,
            'available_at' => $timestamp,
        ]);
    }
}
