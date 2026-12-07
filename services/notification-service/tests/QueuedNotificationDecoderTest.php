<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\EmailNotification;
use App\Notification\Domain\PushNotification;
use App\Notification\Infrastructure\QueuedNotificationDecoder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueuedNotificationDecoderTest extends TestCase
{
    public function testStoredChannelCannotBeOverridden(): void
    {
        $notification = QueuedNotificationDecoder::decode('email', '{"channel":"push","recipient":"buyer@example.test","subject":"Hello","body":"Welcome"}');
        self::assertInstanceOf(EmailNotification::class, $notification);
        self::assertSame('email', $notification->channel());
    }

    public function testPushPayload(): void
    {
        $notification = QueuedNotificationDecoder::decode('push', '{"recipient":"user-123","subject":"Order","body":"Ready"}');
        self::assertInstanceOf(PushNotification::class, $notification);
    }

    #[DataProvider('invalidPayloads')]
    public function testMalformedPayloadIsRejected(string $channel, string $payload): void
    {
        $this->expectException(\InvalidArgumentException::class);
        QueuedNotificationDecoder::decode($channel, $payload);
    }

    public static function invalidPayloads(): iterable
    {
        yield 'malformed JSON' => ['email', '{'];
        yield 'scalar' => ['email', 'true'];
        yield 'list' => ['email', '[]'];
        yield 'missing fields' => ['email', '{"recipient":"buyer@example.test"}'];
        yield 'wrong reference type' => ['email', '{"recipient":"buyer@example.test","subject":"Hi","body":"Hello","newsletter_delivery_id":123}'];
        yield 'unknown channel' => ['sms', '{"recipient":"user-123","subject":"Hi","body":"Hello"}'];
    }
}
