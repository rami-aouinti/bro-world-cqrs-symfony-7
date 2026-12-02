<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Invoice;

use App\Billing\Application\Invoice\InvoiceConflict;
use App\Billing\Application\Invoice\InvoiceRepository;
use App\Billing\Domain\Invoice\Invoice;
use App\Billing\Domain\Invoice\InvoiceSnapshot;
use App\Shared\Contract\Billing\InvoiceIssued;
use App\Shared\Contract\Reporting\CommerceReported;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;

final readonly class DbalInvoiceRepository implements InvoiceRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function issue(InvoiceSnapshot $snapshot): void
    {
        $this->db->transactional(function () use ($snapshot): void {
            // Acquire the series lock before reading the idempotency record.
            $next = (int) $this->db->fetchOne('SELECT next_number FROM billing_invoice_sequence WHERE id = 1 FOR UPDATE');
            if ($next < 1) {
                throw new \RuntimeException('Billing invoice series is missing');
            }

            $fingerprint = $snapshot->fingerprint();
            $existing = $this->db->fetchOne(
                'SELECT fingerprint FROM billing_invoices WHERE id = ? FOR UPDATE',
                [$snapshot->orderId],
            );
            if ($existing !== false) {
                if ($existing !== $fingerprint) {
                    throw new InvoiceConflict('An invoice already exists with a different snapshot');
                }

                return;
            }

            $invoice = Invoice::issue($snapshot, $next, new DateTimeImmutable('now', new DateTimeZone('UTC')));
            $issuedAt = $invoice->issuedAt->format('Y-m-d H:i:s.u');
            $this->db->insert('billing_invoices', [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'sequence_number' => $next,
                'fingerprint' => $fingerprint,
                'owner_hash' => $snapshot->ownerHash,
                'issued_at' => $issuedAt,
                'snapshot' => json_encode($snapshot->data, JSON_THROW_ON_ERROR),
            ]);
            $this->db->insert('billing_invoice_documents', ['invoice_id' => $invoice->id]);
            $this->db->insert('billing_invoice_outbox', [
                'invoice_id' => $invoice->id,
                'event_type' => InvoiceIssued::ROUTING_KEY,
                'occurred_at' => $issuedAt,
                'payload' => json_encode([
                    'invoice_id' => $invoice->id,
                    'order_id' => $snapshot->orderId,
                    'invoice_number' => $invoice->number,
                    'issued_at' => $invoice->issuedAt->format('Y-m-d\TH:i:s.u\Z'),
                ], JSON_THROW_ON_ERROR),
            ]);
            $this->db->insert('billing_invoice_outbox', [
                'invoice_id' => $invoice->id,
                'event_type' => CommerceReported::INVOICE,
                'occurred_at' => $issuedAt,
                'payload' => json_encode([
                    'occurred_at' => $issuedAt,
                    'currency' => $snapshot->data['currency'],
                    'amount_minor' => $snapshot->data['gross_minor'],
                ], JSON_THROW_ON_ERROR),
            ]);
            $this->db->executeStatement('UPDATE billing_invoice_sequence SET next_number = next_number + 1 WHERE id = 1');
        });
    }
}
