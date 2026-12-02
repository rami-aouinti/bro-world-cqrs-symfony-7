<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\CreditNote;

use App\Billing\Application\CreditNote\CreditNoteWriter;
use App\Billing\Application\CreditNote\IssueCreditNote;
use App\Billing\Domain\CreditNote\CreditAllocation;
use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;

final readonly class DbalCreditNoteWriter implements CreditNoteWriter
{
    public function __construct(private Connection $db)
    {
    }

    public function issue(IssueCreditNote $command): void
    {
        $this->db->transactional(function () use ($command): void {
            $invoice = $this->db->fetchAssociative(
                'SELECT number, snapshot FROM billing_invoices WHERE id = ? FOR UPDATE',
                [$command->invoiceId],
            );
            if ($invoice === false) {
                throw new \OutOfBoundsException('Invoice not found');
            }

            $identity = [$command->reason, $command->amounts];
            if ($command->refund !== null) {
                $identity[] = $command->refund;
            }
            $fingerprint = hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
            $existing = $this->db->fetchOne(
                'SELECT fingerprint FROM billing_credit_notes WHERE invoice_id = ? AND id = ? FOR UPDATE',
                [$command->invoiceId, $command->id],
            );
            if ($existing !== false) {
                if ($existing !== $fingerprint) {
                    throw new \DomainException('Credit note already exists with different data');
                }

                return;
            }

            $original = json_decode((string) $invoice['snapshot'], true, 32, JSON_THROW_ON_ERROR);
            $previous = $this->db->fetchAllKeyValue(
                'SELECT line_number, net_minor FROM billing_credit_balances WHERE invoice_id = ?',
                [$command->invoiceId],
            );
            $lines = [];
            $totalNet = $totalTax = 0;
            foreach ($command->amounts as $lineNumber => $amount) {
                $line = $original['lines'][$lineNumber - 1] ?? null;
                if ($line === null) {
                    throw new \InvalidArgumentException('Original invoice line does not exist');
                }
                $already = (int) ($previous[$lineNumber] ?? 0);
                $allocation = CreditAllocation::calculate($line, $already, $amount);
                $lines[] = [
                    'line' => $lineNumber,
                    'description' => $line['description'],
                    'tax_basis_points' => $line['tax_basis_points'],
                    ...$allocation,
                ];
                $totalNet += $allocation['net_minor'];
                $totalTax += $allocation['tax_minor'];
                $this->db->executeStatement(
                    'INSERT INTO billing_credit_balances (invoice_id, line_number, net_minor) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE net_minor = ?',
                    [$command->invoiceId, $lineNumber, $already + $amount, $already + $amount],
                );
            }

            if ($command->refund !== null && ($original['currency'] !== $command->refund->currency
                || $totalNet + $totalTax !== $command->refund->grossMinor)
            ) {
                throw new \DomainException('The credit gross total and currency must match the confirmed refund');
            }

            $next = (int) $this->db->fetchOne('SELECT next_number FROM billing_credit_sequence WHERE id = 1 FOR UPDATE');
            if ($next < 1) {
                throw new \RuntimeException('Billing credit note series is missing');
            }
            $issuedAt = $this->db->fetchOne('SELECT UTC_TIMESTAMP(6)');
            $this->db->executeStatement(
                'INSERT INTO billing_credit_notes (invoice_id, id, number, issued_at, fingerprint, snapshot)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $command->invoiceId, $command->id, sprintf('CRN-%010d', $next), $issuedAt, $fingerprint,
                    json_encode([
                        'invoice_number' => $invoice['number'],
                        'reason' => $command->reason,
                        'currency' => $original['currency'],
                        'lines' => $lines,
                        'net_minor' => $totalNet,
                        'tax_minor' => $totalTax,
                        'gross_minor' => $totalNet + $totalTax,
                        ...($command->refund === null ? [] : ['refund' => [
                            'return_id' => $command->refund->returnId,
                            'payment_version' => $command->refund->paymentVersion,
                        ]]),
                    ], JSON_THROW_ON_ERROR),
                ],
            );
            $this->db->insert('billing_invoice_outbox', [
                'invoice_id' => $command->invoiceId,
                'event_type' => CommerceReported::CREDIT,
                'event_key' => $command->id,
                'occurred_at' => $issuedAt,
                'payload' => json_encode([
                    'occurred_at' => $issuedAt,
                    'currency' => $original['currency'],
                    'amount_minor' => $totalNet + $totalTax,
                ], JSON_THROW_ON_ERROR),
            ]);
            $this->db->executeStatement('UPDATE billing_credit_sequence SET next_number = next_number + 1 WHERE id = 1');
        });
    }
}
