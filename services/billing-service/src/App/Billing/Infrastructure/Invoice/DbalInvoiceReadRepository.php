<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Invoice;

use App\Billing\Application\Invoice\InvoiceReadRepository;
use App\Billing\Application\Invoice\InvoiceView;
use Doctrine\DBAL\Connection;

final readonly class DbalInvoiceReadRepository implements InvoiceReadRepository
{
    private const SELECT_INVOICE = 'SELECT i.id, i.number, i.issued_at, i.snapshot, d.ready_at
        FROM billing_invoices i LEFT JOIN billing_invoice_documents d ON d.invoice_id = i.id';

    public function __construct(private Connection $db)
    {
    }

    public function find(string $id, ?string $ownerHash): ?InvoiceView
    {
        $row = $ownerHash === null
            ? $this->db->fetchAssociative(self::SELECT_INVOICE.' WHERE i.id = ?', [$id])
            : $this->db->fetchAssociative(self::SELECT_INVOICE.' WHERE i.id = ? AND owner_hash = ?', [$id, $ownerHash]);

        return $row === false ? null : $this->view($row);
    }

    public function listForOwner(string $ownerHash, ?string $beforeId): array
    {
        $sql = self::SELECT_INVOICE.' WHERE owner_hash = ?';
        $parameters = [$ownerHash];
        if ($beforeId !== null) {
            $sql .= ' AND sequence_number < (
                SELECT sequence_number FROM billing_invoices WHERE id = ? AND owner_hash = ?
            )';
            $parameters[] = $beforeId;
            $parameters[] = $ownerHash;
        }

        return array_map($this->view(...), $this->db->fetchAllAssociative(
            $sql.' ORDER BY sequence_number DESC LIMIT 26',
            $parameters,
        ));
    }

    public function listForAdmin(?string $beforeId, ?bool $ready, string $number): array
    {
        $sql = self::SELECT_INVOICE.' WHERE 1=1';
        $parameters = [];
        if ($beforeId !== null) {
            $sql .= ' AND i.sequence_number < (SELECT sequence_number FROM billing_invoices WHERE id = ?)';
            $parameters[] = $beforeId;
        }
        if ($ready !== null) $sql .= $ready ? ' AND d.ready_at IS NOT NULL' : ' AND d.ready_at IS NULL';
        if ($number !== '') { $sql .= ' AND i.number LIKE ?'; $parameters[] = $number.'%'; }
        return array_map($this->view(...), $this->db->fetchAllAssociative($sql.' ORDER BY i.sequence_number DESC LIMIT 26', $parameters));
    }

    /** @param array<string, mixed> $row */
    private function view(array $row): InvoiceView
    {
        return new InvoiceView(
            (string) $row['id'],
            (string) $row['number'],
            (string) $row['id'],
            str_replace(' ', 'T', (string) $row['issued_at']).'Z',
            json_decode((string) $row['snapshot'], true, 512, JSON_THROW_ON_ERROR),
            $row['ready_at'] !== null,
        );
    }
}
