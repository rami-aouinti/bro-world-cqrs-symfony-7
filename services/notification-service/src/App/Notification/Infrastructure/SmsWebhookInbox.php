<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsAttemptStatus;
use App\Notification\Domain\SmsCallback;
use App\Notification\Domain\SmsSegmentOutcome;
use Doctrine\DBAL\Connection;

final readonly class SmsWebhookInbox
{
    public function __construct(
        private Connection $db,
        private SmsMultipartLedger $multipart,
        private SmsReceiptRepository $legacy,
    ) {
    }

    // Only authenticated and normalized callbacks from a trusted ingress may enter here.
    public function enqueue(SmsCallback $callback): void
    {
        $this->db->executeStatement(
            'INSERT INTO sms_webhook_inbox(provider,provider_reference,outcome,received_at,next_attempt_at) VALUES(?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE id=id',
            [$callback->provider, $callback->reference, $callback->outcome->value],
        );
    }

    // No external network calls. All participating repositories must share this connection.
    // Exceptions roll back the processing transaction; the pending item remains recoverable.
    public function processOne(): bool
    {
        return $this->db->transactional(function (): bool {
            $row = $this->db->fetchAssociative(
                "SELECT id,provider,provider_reference,outcome FROM sms_webhook_inbox WHERE state='pending' AND next_attempt_at<=UTC_TIMESTAMP(6) ORDER BY next_attempt_at,id LIMIT 1 FOR UPDATE SKIP LOCKED",
            );
            if (!$row) {
                return false;
            }
            $callback = new SmsCallback($row['provider'], $row['provider_reference'], SmsSegmentOutcome::from($row['outcome']));
            $keys = [$callback->provider, $callback->reference];

            $segment = $this->db->fetchOne(
                'SELECT 1 FROM sms_delivery_segments WHERE provider=? AND provider_reference=?',
                $keys,
            );
            $legacy = $this->db->fetchOne(
                'SELECT 1 FROM sms_delivery_attempts WHERE provider=? AND provider_reference=?',
                $keys,
            );

            if ($segment !== false && $legacy !== false) {
                $this->finish($row['id'], 'review');
                return true;
            }
            if ($segment === false && $legacy === false) {
                // A receipt can precede the provider response. Keep it until matched or reviewed.
                $this->db->executeStatement(
                    "UPDATE sms_webhook_inbox SET state=IF(received_at<UTC_TIMESTAMP(6)-INTERVAL 7 DAY,'review','pending'),next_attempt_at=UTC_TIMESTAMP(6)+INTERVAL 5 MINUTE WHERE id=?",
                    [$row['id']],
                );
                return true;
            }

            $applied = $segment !== false
                ? $this->multipart->receipt($callback->provider, $callback->reference, $callback->outcome)
                : $this->legacy->record($callback->provider, $callback->reference, SmsAttemptStatus::from($callback->outcome->value));
            $this->finish($row['id'], $applied ? 'applied' : 'review');

            return true;
        });
    }

    private function finish(int|string $id, string $state): void
    {
        $this->db->executeStatement(
            'UPDATE sms_webhook_inbox SET state=?,processed_at=UTC_TIMESTAMP(6) WHERE id=?',
            [$state, $id],
        );
    }
}
