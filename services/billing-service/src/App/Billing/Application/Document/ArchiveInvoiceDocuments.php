<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Billing\Application\Invoice\InvoiceReadRepository;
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

                $this->db->executeStatement(
                    "UPDATE billing_invoice_documents SET sha256 = ?, ready_at = UTC_TIMESTAMP(6)
                     WHERE invoice_id = ? AND sha256 IS NULL",
                    [hash('sha256', $pdf), $id],
                );
            } catch (\RuntimeException $exception) {
                $this->logger->warning('Invoice PDF archive attempt failed', [
                    'invoice_id' => $id,
                    'reason' => $exception->getMessage(),
                ]);
            }
        }
    }
}
