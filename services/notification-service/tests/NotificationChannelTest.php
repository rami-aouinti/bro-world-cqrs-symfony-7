<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\NotificationChannel;
use App\Notification\Domain\NotificationFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NotificationChannelTest extends TestCase
{
    public function testOnlyImplementedChannelsAreActive(): void
    {
        self::assertSame(['email','push'],NotificationChannel::activeValues());
        foreach ([NotificationChannel::Sms,NotificationChannel::Webhook,NotificationChannel::InApp] as $channel) {
            self::assertFalse($channel->isActive());
        }
    }

    #[DataProvider('invalidMetadata')]
    public function testInvalidChannelMetadataIsRejected(array $extra): void
    {
        $this->expectException(\InvalidArgumentException::class);
        NotificationFactory::create($extra + ['channel'=>'email','recipient'=>'a@example.test','subject'=>'Hi','body'=>'Hello']);
    }

    public static function invalidMetadata(): iterable
    {
        yield [['channel'=>'sms']];
        yield [['channel'=>'webhook']];
        yield [['channel'=>'in_app']];
        yield [['newsletter_delivery_id'=>123]];
        yield [['cart_recovery_id'=>[]]];
        yield [['invoice_id'=>'internal']];
        yield [['channel'=>'push','recipient'=>'user-123','html'=>'<p>Hi</p>']];
    }
}
