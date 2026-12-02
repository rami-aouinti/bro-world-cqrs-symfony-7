<?php

declare(strict_types=1);

namespace App\Billing\Application\Document;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Contract\Billing\InvoiceEmailRequested;
use Doctrine\DBAL\Connection;

final readonly class RequestInvoiceEmailHandler implements CommandHandlerInterface
{
    public function __construct(private Connection $db)
    {
    }

    public function __invoke(RequestInvoiceEmail $command): void
    {
        $this->db->transactional(function () use ($command): void {
            $invoice = $this->db->fetchAssociative(
                'SELECT i.number, d.ready_at FROM billing_invoices i
                 LEFT JOIN billing_invoice_documents d ON d.invoice_id = i.id
                 WHERE i.id = ? AND i.owner_hash = ? FOR UPDATE',
                [$command->id, $command->ownerHash],
            );
            if ($invoice === false) {
                throw new \OutOfBoundsException('Invoice not found');
            }
            if ($invoice['ready_at'] === null) {
                throw new \DomainException('Invoice PDF is pending');
            }

            $this->db->executeStatement(
                'INSERT INTO billing_invoice_outbox (invoice_id, event_type, occurred_at, payload)
                 VALUES (?, ?, UTC_TIMESTAMP(6), ?)
                 ON DUPLICATE KEY UPDATE event_type = billing_invoice_outbox.event_type',
                [
                    $command->id,
                    InvoiceEmailRequested::ROUTING_KEY,
                    json_encode([
                        'invoice_number' => (string) $invoice['number'],
                        'recipient' => $command->recipient,
                    ], JSON_THROW_ON_ERROR),
                ],
            );
        });
    }
}
