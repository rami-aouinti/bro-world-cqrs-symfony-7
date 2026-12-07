<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Application\InvoiceEmailTemplate;
use App\Notification\Domain\EmailNotification;
use App\Notification\Infrastructure\MimeMessageBuilder;
use PHPUnit\Framework\TestCase;

final class InvoiceEmailTemplateTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    public function testPaymentAndInvoiceHaveDifferentSubjects(): void
    {
        $paid = InvoiceEmailTemplate::render('INV-123', true, 'https://shop.example.test');
        $invoice = InvoiceEmailTemplate::render('INV-123', false, 'https://shop.example.test');
        self::assertSame('Payment successful – INV-123', $paid['subject']);
        self::assertSame('Your invoice – INV-123', $invoice['subject']);
        self::assertStringContainsString('https://shop.example.test/profile?tab=invoices', $paid['html']);
        self::assertStringContainsString('INV-123', $paid['text']);
        self::assertStringNotContainsString('Your payment was confirmed', $invoice['text']);
    }

    public function testAllFourLanguagesAndArabicDirection(): void
    {
        foreach (['en', 'de', 'fr', 'ar'] as $locale) {
            $template = InvoiceEmailTemplate::render('INV-123', true, 'https://shop.example.test', $locale);
            self::assertStringContainsString('lang="' . $locale . '"', $template['html']);
            self::assertStringContainsString($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', $template['html']);
        }
    }

    public function testUnknownLanguageFallsBackToEnglish(): void
    {
        $template = InvoiceEmailTemplate::render('INV-123', false, 'https://shop.example.test', 'unknown');
        self::assertStringContainsString('lang="en"', $template['html']);
    }

    public function testUntrustedOriginRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        InvoiceEmailTemplate::render('INV-123', true, 'https://shop.example.test@other.example.test');
    }

    public function testInvalidInvoiceReferenceRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        InvoiceEmailTemplate::render('<script>', true, 'https://shop.example.test');
    }

    public function testNestedMimeWithHtmlAndPdf(): void
    {
        $pdf = '%PDF-1.7 fixture';
        $email = new EmailNotification('buyer@example.test', 'Your invoice INV-123', 'Invoice available', self::ID, hash('sha256', $pdf), 'INV-123');
        $html = InvoiceEmailTemplate::render('INV-123', false, 'https://shop.example.test')['html'];
        $message = MimeMessageBuilder::build($email, 'shop@example.test', self::ID, $pdf, $html);
        self::assertStringContainsString('Content-Type: multipart/mixed;', $message);
        self::assertStringContainsString('Content-Type: multipart/alternative;', $message);
        self::assertStringContainsString('Content-Type: text/plain;', $message);
        self::assertStringContainsString('Content-Type: text/html;', $message);
        self::assertStringContainsString('Content-Type: application/pdf', $message);
        self::assertStringContainsString(base64_encode($pdf), $message);
        self::assertArrayNotHasKey('html', $email->payload());
    }
}
