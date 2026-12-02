<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\CreditNote;

use App\Billing\Application\CreditNote\GetCreditNote;
use App\Shared\Application\Query\QueryHandlerInterface;
use Doctrine\DBAL\Connection;

final readonly class GetCreditNoteHandler implements QueryHandlerInterface
{
    public function __construct(private Connection $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function __invoke(GetCreditNote $query): ?array
    {
        $sql = 'SELECT c.id, c.invoice_id, c.number, c.issued_at, c.snapshot
            FROM billing_credit_notes c JOIN billing_invoices i ON i.id = c.invoice_id
            WHERE c.invoice_id = ? AND c.id = ?';
        $parameters = [$query->invoiceId, $query->id];
        if ($query->ownerHash !== null) {
            $sql .= ' AND i.owner_hash = ?';
            $parameters[] = $query->ownerHash;
        }
        $row = $this->db->fetchAssociative($sql, $parameters);
        if ($row === false) {
            return null;
        }
        $row['issued_at'] = str_replace(' ', 'T', (string) $row['issued_at']).'Z';
        $row['snapshot'] = json_decode((string) $row['snapshot'], true, 32, JSON_THROW_ON_ERROR);

        return $row;
    }
}
