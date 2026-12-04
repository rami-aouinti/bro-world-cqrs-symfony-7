<?php
declare(strict_types=1);
namespace App\Shared\Infrastructure\Enterprise;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final readonly class TransactionalInbox
{
    public function __construct(private Connection $db) {}

    /** @param callable(): void $effect */
    public function process(string $eventId, string $fingerprint, callable $effect): void
    {
        $this->db->transactional(function () use ($eventId,$fingerprint,$effect): void {
            try {
                $this->db->insert('enterprise_inbox', [
                    'event_id'=>$eventId, 'fingerprint'=>$fingerprint, 'received_at'=>gmdate('Y-m-d H:i:s'),
                ]);
            } catch (UniqueConstraintViolationException) {
                $stored = $this->db->fetchOne('SELECT fingerprint FROM enterprise_inbox WHERE event_id=? FOR UPDATE', [$eventId]);
                if ($stored !== $fingerprint) {
                    throw new UnrecoverableMessageHandlingException('Conflicting event identity');
                }
                return;
            }
            $effect();
        });
    }
}
