<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use Doctrine\DBAL\Connection;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetInvoicePdfHandler implements QueryHandlerInterface
{
    public function __construct(private Connection $db, private InvoiceDocumentStorage $storage)
    {
    }

    /** @return array{number: string, pdf: ?string}|null */
    public function __invoke(GetInvoicePdf $query): ?array
    {
        $row = $this->db->fetchAssociative(
            "SELECT i.number, d.sha256 FROM billing_invoices i
             LEFT JOIN billing_invoice_documents d ON d.invoice_id = i.id
             WHERE i.id = ?".($query->ownerHash === null ? "" : " AND i.owner_hash = ?"),
            $query->ownerHash === null ? [$query->id] : [$query->id, $query->ownerHash],
        );
        if ($row === false) {
            return null;
        }
        if ($row['sha256'] === null) {
            return ['number' => (string) $row['number'], 'pdf' => null];
        }

        $pdf = $this->storage->read($query->id);
        if ($pdf === null || !hash_equals((string) $row['sha256'], hash('sha256', $pdf))) {
            throw new \RuntimeException('Archived invoice document integrity check failed');
        }

        return ['number' => (string) $row['number'], 'pdf' => $pdf];
    }
}
