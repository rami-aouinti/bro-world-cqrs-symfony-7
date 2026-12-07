<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsPurpose;
use Doctrine\DBAL\Connection;

final readonly class SmsConsentRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function allowed(string $recipientKey, SmsPurpose $purpose): bool
    {
        self::validateKey($recipientKey);

        return (int) $this->db->fetchOne(
            'SELECT granted FROM sms_consents WHERE recipient_key=? AND purpose=?',
            [$recipientKey, $purpose->value],
        ) === 1;
    }

    public function record(string $recipientKey, SmsPurpose $purpose, bool $granted, string $actorKey): void
    {
        self::validateKey($recipientKey);
        self::validateKey($actorKey);
        $this->db->transactional(function () use ($recipientKey, $purpose, $granted, $actorKey): void {
            $this->db->executeStatement(
                'INSERT INTO sms_consents(recipient_key,purpose,granted,updated_at) VALUES(?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE granted=?,updated_at=UTC_TIMESTAMP(6)',
                [$recipientKey, $purpose->value, (int) $granted, (int) $granted],
            );
            $this->db->executeStatement(
                'INSERT INTO sms_consent_events(recipient_key,purpose,granted,actor_key,occurred_at) VALUES(?,?,?,?,UTC_TIMESTAMP(6))',
                [$recipientKey, $purpose->value, (int) $granted, $actorKey],
            );
        });
    }

    public function overview(string $recipientKey): array
    {
        self::validateKey($recipientKey);
        $rows = $this->db->fetchAllAssociative(
            'SELECT purpose,granted,updated_at FROM sms_consents WHERE recipient_key=?',
            [$recipientKey],
        );
        $indexed = array_column($rows, null, 'purpose');
        $items = [];
        foreach (SmsPurpose::cases() as $purpose) {
            $row = $indexed[$purpose->value] ?? null;
            $items[] = [
                'purpose'=>$purpose->value,
                'granted'=>$row !== null && (int) $row['granted'] === 1,
                'updated_at'=>$row['updated_at'] ?? null,
            ];
        }
        return $items;
    }

    public function history(string $recipientKey, int $page): array
    {
        self::validateKey($recipientKey);
        if ($page < 1 || $page > 1000) {
            throw new \InvalidArgumentException('Invalid consent history page');
        }
        $rows = $this->db->fetchAllAssociative(
            'SELECT CAST(id AS CHAR) AS id,purpose,granted,occurred_at FROM sms_consent_events WHERE recipient_key=? ORDER BY id DESC LIMIT 26 OFFSET '.(($page-1)*25),
            [$recipientKey],
        );
        $items = array_map(static function (array $row): array {
            $row['granted'] = (int) $row['granted'] === 1;
            return $row;
        }, array_slice($rows,0,25));
        return ['items'=>$items,'page'=>$page,'has_more'=>$page<1000 && count($rows)>25];
    }

    private static function validateKey(string $key): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $key)) {
            throw new \InvalidArgumentException('Invalid pseudonymous key');
        }
    }
}
