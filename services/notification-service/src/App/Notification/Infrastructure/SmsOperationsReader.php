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
