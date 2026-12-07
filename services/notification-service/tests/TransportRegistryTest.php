<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\Transport;
use App\Notification\Infrastructure\TransportRegistry;
use PHPUnit\Framework\TestCase;

final class TransportRegistryTest extends TestCase
{
    public function testResolvesRegisteredChannels(): void
    {
        $email = $this->createMock(Transport::class);
        $push = $this->createMock(Transport::class);
        $registry = new TransportRegistry(['email' => $email, 'push' => $push]);
        self::assertSame($email, $registry->get('email'));
        self::assertSame($push, $registry->get('push'));
    }

    public function testMissingTransportFailsClosed(): void
    {
        $registry = new TransportRegistry([]);
        $this->expectException(\LogicException::class);
        $registry->get('email');
    }

    public function testEmptyChannelIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TransportRegistry(['' => $this->createMock(Transport::class)]);
    }
}
