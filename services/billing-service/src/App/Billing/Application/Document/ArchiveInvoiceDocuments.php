<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Billing\Application\Invoice\InvoiceReadRepository;
use App\Shared\Contract\Billing\InvoiceDocumentReady;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

final readonly class ArchiveInvoiceDocuments
{
    public function __construct(
        private Connection $db,
        private InvoiceReadRepository $invoices,
        private InvoicePdfRenderer $renderer,
        private InvoiceDocumentStorage $storage,
        private LoggerInterface $logger,
        private AutomaticInvoiceEmail $emails,
    ) {
    }

    public function runBatch(): void
    {
        $ids = $this->db->fetchFirstColumn(
            "SELECT invoice_id FROM billing_invoice_documents
             WHERE sha256 IS NULL
               AND (attempted_at IS NULL OR attempted_at < UTC_TIMESTAMP(6) - INTERVAL 1 MINUTE)
             ORDER BY attempted_at, invoice_id LIMIT 10",
        );

        foreach ($ids as $id) {
            $id = (string) $id;
            $claimed = $this->db->executeStatement(
                "UPDATE billing_invoice_documents SET attempted_at = UTC_TIMESTAMP(6)
                 WHERE invoice_id = ? AND sha256 IS NULL
                   AND (attempted_at IS NULL OR attempted_at < UTC_TIMESTAMP(6) - INTERVAL 1 MINUTE)",
                [$id],
            );
            if ($claimed !== 1) {
                continue;
            }

            try {
                $invoice = $this->invoices->find($id, null);
                if ($invoice === null) {
                    throw new \RuntimeException('Invoice snapshot is missing');
                }
                $pdf = $this->storage->read($id);
                if ($pdf === null) {
                    $this->storage->create($id, $this->renderer->render($invoice));
                    $pdf = $this->storage->read($id);
                }
                if ($pdf === null || !str_starts_with($pdf, '%PDF-')) {
                    throw new \RuntimeException('Archived invoice PDF is missing or invalid');
                }

                $checksum = hash('sha256', $pdf);
                $this->db->transactional(function () use ($id, $invoice, $checksum): void {
                    $readyAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                    $timestamp = $readyAt->format('Y-m-d H:i:s.u');
                    $updated = $this->db->executeStatement(
                        'UPDATE billing_invoice_documents SET sha256 = ?, ready_at = ?
                         WHERE invoice_id = ? AND sha256 IS NULL',
                        [$checksum, $timestamp, $id],
                    );
                    if ($updated === 1) {
                        $this->db->insert('billing_invoice_outbox', [
                            'invoice_id' => $id,
                            'event_type' => InvoiceDocumentReady::ROUTING_KEY,
                            'occurred_at' => $timestamp,
                            'payload' => json_encode([
                                'order_id' => $invoice->orderId,
                                'invoice_number' => $invoice->number,
                                'ready_at' => $readyAt->format('Y-m-d\TH:i:s.u\Z'),
                            ], JSON_THROW_ON_ERROR),
                        ]);
                    }
                    $this->emails->enqueueIfReady($id);
                });
            } catch (\RuntimeException $exception) {
                $this->logger->warning('Invoice PDF archive attempt failed', [
                    'invoice_id' => $id,
                    'reason' => $exception->getMessage(),
                ]);
            }
        }
    }
}
