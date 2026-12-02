<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\AllocateRefund;
use App\Returns\Application\Rma\RefundAllocationRepository;
use App\Returns\Domain\RefundCalculator;
use App\Returns\Domain\ReturnStatus;
use Doctrine\DBAL\Connection;

final readonly class DbalRefundAllocationRepository implements RefundAllocationRepository
{
    public function __construct(private Connection $db, private RefundCalculator $calculator)
    {
    }

    public function allocate(AllocateRefund $command): void
    {
        $purchased = $command->purchased;
        ksort($purchased, SORT_STRING);
        $pricing = array_map(static fn (array $line): array => [$line['unit_cents'], $line['quantity']], $purchased);
        $hash = hash('sha256', json_encode([$command->currency, $command->capturedCents, $pricing], JSON_THROW_ON_ERROR));

        $this->db->transactional(function () use ($command, $purchased, $hash): void {
            $locked = $this->db->fetchOne(
                'SELECT order_id FROM return_order_locks WHERE order_id = ? FOR UPDATE',
                [$command->orderId],
            );
            if ($locked === false) {
                throw new \OutOfBoundsException('Return order not found.');
            }

            $status = $this->db->fetchOne(
                'SELECT status FROM return_requests WHERE id = ? AND order_id = ? FOR UPDATE',
                [$command->returnId, $command->orderId],
            );
            if ($status === false) {
                throw new \OutOfBoundsException('Return not found for this order.');
            }
            if ($status !== ReturnStatus::Inspected->value) {
                throw new \DomainException('Only inspected returns can be allocated.');
            }

            $allocations = $this->db->fetchAllAssociative(
                'SELECT return_id, pricing_hash FROM return_refund_allocations WHERE order_id = ?',
                [$command->orderId],
            );
            foreach ($allocations as $allocation) {
                if ($allocation['pricing_hash'] !== $hash) {
                    throw new \DomainException('Pricing differs from the snapshot already used for this order.');
                }
                if ($allocation['return_id'] === $command->returnId) {
                    return;
                }
            }

            $accepted = $this->db->fetchAllKeyValue(
                'SELECT order_line_id, accepted_quantity FROM return_lines
                 WHERE return_id = ? AND accepted_quantity > 0',
                [$command->returnId],
            );
            $previous = $this->db->fetchAllKeyValue(
                'SELECT l.order_line_id, SUM(l.accepted_quantity)
                 FROM return_refund_allocations a JOIN return_lines l ON l.return_id = a.return_id
                 WHERE a.order_id = ? AND l.accepted_quantity > 0 GROUP BY l.order_line_id',
                [$command->orderId],
            );
            $quote = $this->calculator->quote($purchased, $command->capturedCents,
                array_map('intval', $accepted), array_map('intval', $previous));
            $this->db->insert('return_refund_allocations', [
                'return_id' => $command->returnId,
                'order_id' => $command->orderId,
                'pricing_hash' => $hash,
                'cents' => $quote['cents'],
                'currency' => $command->currency,
                'line_amounts' => json_encode((object) $quote['lines'], JSON_THROW_ON_ERROR),
                'allocated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
            ]);
        });
    }
}
