<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class SmsAttemptJournal
{
    public function __construct(private Connection $db)
    {
    }

    // Only trusted internal callers may record provider outcomes.
    public function transition(string $id, int $attempt, SmsAttemptStatus $expected, SmsAttemptStatus $next, ?string $reference = null): bool
    {
        if (!Uuid::isValid($id) || $attempt < 1 || !$expected->canTransitionTo($next)) {
            throw new \InvalidArgumentException('Invalid SMS attempt transition');
        }
        if ($reference !== null && !preg_match('/^[A-Za-z0-9._:-]{1,191}$/D', $reference)) {
            throw new \InvalidArgumentException('Invalid provider reference');
        }

        return $this->db->transactional(function () use ($id, $attempt, $expected, $next, $reference): bool {
            $row = $this->db->fetchAssociative(
                'SELECT status,provider_reference FROM sms_delivery_attempts WHERE notification_id=? AND attempt=? FOR UPDATE',
                [$id, $attempt],
            );
            if (!$row || $row['status'] !== $expected->value) {
                return false;
            }
            $previous = $row['provider_reference'];
            if ($previous !== null && $reference !== null && $previous !== $reference) {
                throw new \DomainException('Provider reference cannot change');
            }
            $effective = $previous ?? $reference;
            if ($next->requiresReference() && $effective === null) {
                throw new \DomainException('Provider reference is required');
            }
            return $this->db->executeStatement(
                'UPDATE sms_delivery_attempts SET status=?,provider_reference=?,updated_at=UTC_TIMESTAMP(6) WHERE notification_id=? AND attempt=? AND status=?',
                [$next->value, $effective, $id, $attempt, $expected->value],
            ) === 1;
        });
    }
}
