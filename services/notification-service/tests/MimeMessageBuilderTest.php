<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\EmailNotification;
use App\Notification\Infrastructure\MimeMessageBuilder;
use PHPUnit\Framework\TestCase;

final class MimeMessageBuilderTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    public function testPlainTextEnvelope(): void
    {
        $message = MimeMessageBuilder::build(new EmailNotification('buyer@example.test', 'Welcome', 'Hello'), 'shop@example.test', self::ID);
        self::assertStringContainsString("Message-ID: <" . self::ID . "@bro-world.local>\r\n", $message);
        self::assertStringContainsString("Content-Type: text/plain; charset=UTF-8\r\n", $message);
        self::assertStringEndsWith(base64_encode('Hello') . "\r\n", $message);
    }

    public function testUnicodeSubjectIsFoldedIntoValidEncodedWords(): void
    {
        $subject = str_repeat('مرحبا été ', 15);
        $message = MimeMessageBuilder::build(new EmailNotification('buyer@example.test', $subject, 'Hello'), 'shop@example.test', self::ID);
        preg_match_all('/=\?UTF-8\?B\?([A-Za-z0-9+\/=]+)\?=/', $message, $matches);
        self::assertGreaterThan(1, count($matches[0]));
        foreach ($matches[0] as $word) {
            self::assertLessThanOrEqual(75, strlen($word));
        }
        self::assertSame($subject, implode('', array_map('base64_decode', $matches[1])));
    }

    public function testHtmlAlternativeHasBothParts(): void
    {
        $email = new EmailNotification('buyer@example.test', 'Welcome', 'Hello', html: '<p>Hello</p>');
        $message = MimeMessageBuilder::build($email, 'shop@example.test', self::ID);
        self::assertStringContainsString('Content-Type: multipart/alternative;', $message);
        self::assertStringContainsString('Content-Type: text/plain;', $message);
        self::assertStringContainsString('Content-Type: text/html;', $message);
        self::assertStringContainsString(base64_encode('<p>Hello</p>'), $message);
    }

    public function testInvoiceAttachmentHasMixedEnvelope(): void
    {
        $pdf = '%PDF-1.7 test';
        $email = new EmailNotification('buyer@example.test', 'Invoice', 'Hello', self::ID, hash('sha256', $pdf), 'INV-123');
        $message = MimeMessageBuilder::build($email, 'shop@example.test', self::ID, $pdf);
        self::assertStringContainsString('Content-Type: multipart/mixed;', $message);
        self::assertStringContainsString('Content-Disposition: attachment; filename="INV-123.pdf"', $message);
        self::assertStringContainsString(base64_encode($pdf), $message);
    }

    public function testMissingAttachmentIsRejected(): void
    {
        $email = new EmailNotification('buyer@example.test', 'Invoice', 'Hello', self::ID, str_repeat('a', 64), 'INV-123');
        $this->expectException(\InvalidArgumentException::class);
        MimeMessageBuilder::build($email, 'shop@example.test', self::ID);
    }

    public function testEnvelopeInjectionIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        MimeMessageBuilder::build(new EmailNotification('buyer@example.test', 'Hello', 'Hello'), "shop@example.test\r\nBcc: other@example.test", self::ID);
    }
}
