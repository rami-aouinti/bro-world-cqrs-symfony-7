<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure;

use App\Marketing\Application\ChangeRecord;
use App\Marketing\Domain\Campaign;
use App\Marketing\Domain\CampaignStatus;
use Doctrine\DBAL\Connection;

final readonly class RecordRepository
{
    private CampaignEventRecorder $events;

    public function __construct(private Connection $db, ?CampaignEventRecorder $events = null)
    {
        $this->events = $events ?? new CampaignEventRecorder($db);
    }

    public function change(ChangeRecord $command): void
    {
        $id = Campaign::uuid($command->id);
        $this->db->transactional(function () use ($id, $command): void {
            $row = $this->db->fetchAssociative(
                'SELECT * FROM marketing_records WHERE id=? FOR UPDATE',
                [$id]
            );
            $now = gmdate('Y-m-d H:i:s');

            if ($command->status !== null) {
                if ($row === false) {
                    throw new \DomainException('Record not found');
                }
                $this->assertVersion($row, $command->version);
                Campaign::transition($row['status'], $command->status);
                $status = $command->status;
                $version = (int) $row['version'] + 1;
                $payload = $row['payload'];
                $this->db->update('marketing_records', [
                    'status' => $status,
                    'version' => $version,
                    'updated_at' => $now,
                ], ['id' => $id]);
            } else {
                $data = Campaign::validate($command->input);
                $payload = json_encode($data, JSON_THROW_ON_ERROR);
                if ($command->version !== null) {
                    $this->assertVersion($row, $command->version);
                    if (!in_array($row['status'], [
                        CampaignStatus::Draft->value,
                        CampaignStatus::Active->value,
                        CampaignStatus::Paused->value,
                    ], true)) {
                        throw new \DomainException('Campaign is read-only');
                    }
                    if ($this->decode($row)['data'] == $data) {
                        return;
                    }
                    $status = $row['status'];
                    $version = $command->version + 1;
                    $this->db->update('marketing_records', [
                        'payload' => $payload,
                        'version' => $version,
                        'updated_at' => $now,
                    ], ['id' => $id]);
                } else {
                    if ($row !== false) {
                        if ($this->decode($row)['data'] != $data) {
                            throw new \DomainException('Record ID conflict');
                        }

                        return;
                    }
                    $status = Campaign::INITIAL;
                    $version = 1;
                    $this->db->insert('marketing_records', [
                        'id' => $id,
                        'status' => $status,
                        'version' => $version,
                        'payload' => $payload,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->events->record($id, $version, $status, $command->actor, $payload, $now);
        });
    }

    /** @param array<string, mixed>|false $row */
    private function assertVersion(array|false $row, ?int $version): void
    {
        if ($row === false || $version !== (int) $row['version']) {
            throw new \DomainException('Version conflict');
        }
    }

    private function decode(array $row): array
    {
        $row['version'] = (int) $row['version'];
        $row['data'] = json_decode($row['payload'], true, 32, JSON_THROW_ON_ERROR);
        unset($row['payload']);

        return $row;
    }

    public function find(string $id): ?array
    {
        $row = $this->db->fetchAssociative('SELECT * FROM marketing_records WHERE id=?', [Campaign::uuid($id)]);

        return $row === false ? null : $this->decode($row);
    }

    public function page(int $page): array
    {
        $page = max(1, min(10000, $page));

        return [
            'items' => array_map($this->decode(...), $this->db->fetchAllAssociative(
                'SELECT * FROM marketing_records ORDER BY created_at DESC,id LIMIT 50 OFFSET ' . (50 * ($page - 1))
            )),
            'total' => (int) $this->db->fetchOne('SELECT COUNT(*) FROM marketing_records'),
            'page' => $page,
            'limit' => 50,
        ];
    }
}
