<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Payment\Messaging\PaymentOutboxMessage;
use App\Shared\Application\UtcDateRange;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final readonly class PaymentReportingReplay
{
    public function __construct(private Connection $db, private SenderInterface $sender) {}

    /** @return array{published: int, nextCursor: ?string} */
    public function replay(UtcDateRange $range, string $after, int $limit): array
    {
        if ($limit < 1 || $limit > 1000) {
            throw new \InvalidArgumentException('Use a batch size between 1 and 1000.');
        }

        $rows = $this->db->fetchAllAssociative(
            "SELECT event_id, event_type, payload FROM payment_outbox
             WHERE created_at >= ? AND created_at < ? AND event_id > ?
               AND published_at IS NOT NULL
               AND event_type IN ('payment.captured.v1', 'payment.partially_refunded.v1', 'payment.refunded.v1')
             ORDER BY event_id LIMIT ".($limit + 1),
            [$range->from.' 00:00:00', $range->to.' 00:00:00', $after],
        );
        $hasMore = count($rows) > $limit;
        $batch = array_slice($rows, 0, $limit);
        foreach ($batch as $row) {
            $this->sender->send(PaymentOutboxMessage::fromRow($row));
        }

        return ['published' => count($batch), 'nextCursor' => $hasMore ? $batch[$limit - 1]['event_id'] : null];
    }
}
