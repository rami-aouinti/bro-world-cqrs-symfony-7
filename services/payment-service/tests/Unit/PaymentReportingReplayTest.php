<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Payment\Application\PaymentReportingReplay;
use App\Payment\Messaging\PaymentEvent;
use App\Shared\Application\UtcDateRange;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final class PaymentReportingReplayTest extends TestCase
{
    public function testSendsOnlyPageAndKeepsOriginalEventIdentity(): void
    {
        $eventId = '8a78e313-1234-4567-8123-123456789ab2';
        $after = '8a78e313-1234-4567-8123-123456789ab1';
        $payload = [
            'event_id' => $eventId,
            'order_id' => $after,
            'cents' => 999,
            'currency' => 'EUR',
            'status' => 'partially_refunded',
            'version' => 1,
            'aggregate_version' => 3,
            'occurred_at' => '2026-10-01T10:00:00Z',
        ];
        $row = [
            'event_id' => $eventId,
            'event_type' => 'payment.partially_refunded.v1',
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
        ];

        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('LIMIT 2'), ['2026-10-01 00:00:00', '2026-10-02 00:00:00', $after])
            ->willReturn([$row, ['event_id' => 'lookahead']]);
        $db->expects(self::never())->method('executeStatement');

        $sender = $this->createMock(SenderInterface::class);
        $sender->expects(self::once())->method('send')->willReturnCallback(
            static function (Envelope $envelope) use ($payload): Envelope {
                $event = $envelope->getMessage();
                self::assertInstanceOf(PaymentEvent::class, $event);
                self::assertSame($payload, $event->payload);
                $stamp = $envelope->last(AmqpStamp::class);
                self::assertSame('payment.partially_refunded.v1', $stamp?->getRoutingKey());
                self::assertSame($payload['event_id'], $stamp?->getAttributes()['message_id']);

                return $envelope;
            },
        );

        $result = (new PaymentReportingReplay($db, $sender))->replay(new UtcDateRange('2026-10-01', '2026-10-02'), $after, 1);
        self::assertSame(['published' => 1, 'nextCursor' => $eventId], $result);
    }
}
