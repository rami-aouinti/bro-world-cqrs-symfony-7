<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\NotificationFactory;
use App\Notification\Domain\SmsNotification;
use App\Notification\Infrastructure\SmsProvider;
use App\Notification\Infrastructure\SmsTransport;
use PHPUnit\Framework\TestCase;

final class SmsNotificationTest extends TestCase
{
    public function testSandboxOptInAndRoundTrip(): void
    {
        $data=['channel'=>'sms','recipient'=>'+491234567890','subject'=>'Order','body'=>'Ready'];
        $notification=NotificationFactory::create($data,false,true);
        self::assertInstanceOf(SmsNotification::class,$notification);
        self::assertSame($notification->payload(),NotificationFactory::create($data,true)->payload());
        $provider=$this->createMock(SmsProvider::class);
        $provider->expects(self::once())->method('send')->with($notification,'job');
        (new SmsTransport($provider,true))->send($notification,'job');
    }

    public function testDisabledTransportNeverCallsProvider(): void
    {
        $provider=$this->createMock(SmsProvider::class);
        $provider->expects(self::never())->method('send');
        $this->expectException(\LogicException::class);
        (new SmsTransport($provider,false))->send(new SmsNotification('+491234567890','Order','Ready'),'job');
    }

    public function testInvalidRecipientIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SmsNotification('0123','Order','Ready');
    }

    public function testPublicFactoryRejectsCallerOwnedMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        NotificationFactory::create(['channel'=>'sms','recipient'=>'+491234567890','subject'=>'Order','body'=>'Ready','delivery_mode'=>'live'],false,true);
    }

    public function testSandboxTransportRejectsLiveMode(): void
    {
        $provider=$this->createMock(SmsProvider::class);
        $provider->expects(self::never())->method('send');
        $this->expectException(\App\Notification\Infrastructure\SmsProviderException::class);
        (new SmsTransport($provider,true))->send(new SmsNotification('+491234567890','Order','Ready',\App\Notification\Domain\SmsDeliveryMode::Live),'job');
    }

    public function testSandboxPayloadRemainsCompatibleWithExistingRequestHashes(): void
    {
        $notification=new SmsNotification('+491234567890','Order','Ready');
        self::assertSame(\App\Notification\Domain\SmsDeliveryMode::Sandbox,$notification->mode);
        self::assertSame(['recipient'=>'+491234567890','subject'=>'Order','body'=>'Ready'],$notification->payload());
    }
}
