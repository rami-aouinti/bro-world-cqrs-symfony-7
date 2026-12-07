<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Application\TransactionalEmailLibrary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TransactionalEmailLibraryTest extends TestCase
{
    #[DataProvider('templates')]
    public function testTemplate(string $type, string $locale): void
    {
        $result = TransactionalEmailLibrary::render($type, $locale, 'https://shop.example.test', 'REF-123');
        self::assertNotEmpty($result['subject']);
        self::assertStringContainsString('https://shop.example.test/profile', $result['text']);
        self::assertStringContainsString('lang="' . $locale . '"', $result['html']);
        self::assertStringContainsString($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', $result['html']);
        self::assertStringContainsString('BRO WORLD', $result['html']);
        if ($type !== 'welcome') {
            self::assertStringContainsString('REF-123', $result['subject']);
            self::assertStringContainsString('REF-123', $result['html']);
        }
    }

    public static function templates(): iterable
    {
        foreach (TransactionalEmailLibrary::TYPES as $type) {
            foreach (['en', 'de', 'fr', 'ar'] as $locale) {
                yield $type . '-' . $locale => [$type, $locale];
            }
        }
    }

    public function testUnknownTypeRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TransactionalEmailLibrary::render('unknown', 'en', 'https://shop.example.test');
    }

    public function testInvalidReferenceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TransactionalEmailLibrary::render('shipping', 'en', 'https://shop.example.test', '<script>');
    }

    public function testInvalidOriginRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        TransactionalEmailLibrary::render('welcome', 'en', 'https://shop.example.test@other.example.test');
    }

    public function testUnknownLocaleFallsBackToEnglish(): void
    {
        $result = TransactionalEmailLibrary::render('welcome', 'unknown', 'https://shop.example.test');
        self::assertSame('Welcome to Bro World', $result['subject']);
        self::assertStringContainsString('lang="en"', $result['html']);
    }
}
