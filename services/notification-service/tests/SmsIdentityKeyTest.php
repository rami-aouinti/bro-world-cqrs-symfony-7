<?php
declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\SmsIdentityKey;
use PHPUnit\Framework\TestCase;

final class SmsIdentityKeyTest extends TestCase
{
    public function testStableScopedAndKeyedIdentifiers(): void
    {
        $key = new SmsIdentityKey(str_repeat('a', 64));
        $number = '+491234567890';
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $key->recipient($number));
        self::assertSame($key->recipient($number), $key->recipient($number));
        self::assertNotSame($key->recipient($number), $key->actor($number));
        self::assertNotSame($key->recipient($number), hash('sha256', $number));
        self::assertNotSame($key->recipient($number), (new SmsIdentityKey(str_repeat('b', 64)))->recipient($number));
    }

    public function testMissingSecretFailsClosed(): void
    {
        $this->expectException(\LogicException::class);
        (new SmsIdentityKey(''))->recipient('+491234567890');
    }

    public function testInvalidRecipientRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new SmsIdentityKey(str_repeat('a', 64)))->recipient('0123');
    }
}
