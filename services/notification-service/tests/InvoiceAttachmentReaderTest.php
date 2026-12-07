<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Infrastructure\InvoiceAttachmentReader;
use PHPUnit\Framework\TestCase;

final class InvoiceAttachmentReaderTest extends TestCase
{
    public function testValidPdf(): void
    {
        $pdf = '%PDF-1.7 fixture';
        InvoiceAttachmentReader::validateContent($pdf, hash('sha256', $pdf));
        $this->addToAssertionCount(1);
    }

    public function testWrongChecksum(): void
    {
        $this->expectException(\RuntimeException::class);
        InvoiceAttachmentReader::validateContent('%PDF-1.7 fixture', str_repeat('0', 64));
    }

    public function testInvalidSignature(): void
    {
        $body = '<html>Not a PDF</html>';
        $this->expectException(\RuntimeException::class);
        InvoiceAttachmentReader::validateContent($body, hash('sha256', $body));
    }

    public function testOversizedPdf(): void
    {
        $pdf = '%PDF-' . str_repeat('x', 10 * 1024 * 1024);
        $this->expectException(\RuntimeException::class);
        InvoiceAttachmentReader::validateContent($pdf, hash('sha256', $pdf));
    }

    public function testInvalidReferenceBeforeNetworkAccess(): void
    {
        $reader = new InvoiceAttachmentReader('', '', '', '', '');
        $this->expectException(\InvalidArgumentException::class);
        $reader->read('invalid', str_repeat('a', 64));
    }
}
