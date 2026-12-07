<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use Doctrine\DBAL\Connection;

final readonly class SmsOperationsReader
{
    private const PAGE_SIZE = 25;

    public function __construct(private Connection $db)
    {
    }

    public function attempts(int $page, string $status = '', string $provider = ''): array
    {
        if ($status !== '' && SmsAttemptStatus::tryFrom($status) === null) {
            throw new \InvalidArgumentException('Invalid SMS attempt status');
        }
        return $this->read(
            'SELECT notification_id,attempt,provider,status,CAST(reserved_micros AS CHAR) AS reserved_micros,created_at,updated_at FROM sms_delivery_attempts',
            'status', $status, $provider, $page, 'created_at DESC,notification_id DESC,attempt DESC',
        );
    }

    public function inbox(int $page, string $state = '', string $provider = ''): array
    {
        if ($state !== '' && !in_array($state, ['pending','applied','review'], true)) {
            throw new \InvalidArgumentException('Invalid SMS inbox state');
        }
        return $this->read(
            'SELECT CAST(id AS CHAR) AS id,provider,outcome,state,received_at,next_attempt_at,processed_at FROM sms_webhook_inbox',
            'state', $state, $provider, $page, 'id DESC',
        );
    }

    public function detail(string $id, int $attempt): ?array
    {
        if (!\Ramsey\Uuid\Uuid::isValid($id) || $attempt < 1 || $attempt > 4294967295) {
            throw new \InvalidArgumentException('Invalid SMS attempt identity');
        }

        return $this->db->transactional(function () use ($id, $attempt): ?array {
            $row = $this->db->fetchAssociative(
                'SELECT notification_id,attempt,provider,status,provider_reference,CAST(reserved_micros AS CHAR) AS reserved_micros,created_at,updated_at FROM sms_delivery_attempts WHERE notification_id=? AND attempt=?',
                [$id, $attempt],
            );
            if (!$row) {
                return null;
            }
            $segments = $this->db->fetchAllAssociative(
                'SELECT status,created_at,updated_at FROM sms_delivery_segments WHERE notification_id=? AND attempt=? ORDER BY created_at,provider_reference LIMIT 101',
                [$id, $attempt],
            );
            $receipts = $this->db->fetchAllAssociative(
                'SELECT r.status,r.received_at FROM sms_delivery_receipts r WHERE r.provider=? AND (r.provider_reference=? OR EXISTS (SELECT 1 FROM sms_delivery_segments s WHERE s.notification_id=? AND s.attempt=? AND s.provider=r.provider AND s.provider_reference=r.provider_reference)) ORDER BY r.received_at DESC,r.provider_reference,r.status LIMIT 101',
                [$row['provider'], $row['provider_reference'], $id, $attempt],
            );
            unset($row['provider_reference']);
            $row['attempt'] = (int) $row['attempt'];

            return ['attempt'=>$row,'segments'=>array_slice($segments,0,100),'receipts'=>array_slice($receipts,0,100),'segments_truncated'=>count($segments)>100,'receipts_truncated'=>count($receipts)>100];
        });
    }

    private function read(string $sql, string $field, string $status, string $provider, int $page, string $order): array
    {
        if ($page < 1 || $page > 1000 || ($provider !== '' && !in_array($provider, ['twilio','vonage'], true))) {
            throw new \InvalidArgumentException('Invalid SMS operations filter');
        }
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = $field.'=?';
            $params[] = $status;
        }
        if ($provider !== '') {
            $where[] = 'provider=?';
            $params[] = $provider;
        }
        $offset = ($page-1)*self::PAGE_SIZE;
        $rows = $this->db->fetchAllAssociative($sql.($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY '.$order.' LIMIT 26 OFFSET '.$offset, $params);

        return ['items'=>array_slice($rows,0,self::PAGE_SIZE),'page'=>$page,'has_more'=>$page<1000 && count($rows)>self::PAGE_SIZE];
    }
}
