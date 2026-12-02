<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\GetAdminReturn;
use App\Returns\Application\Rma\GetReturn;
use App\Returns\Application\Rma\ListOrderReturns;
use App\Returns\Application\Rma\ListReturns;
use App\Returns\Application\Rma\ReturnReadRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final readonly class DbalReturnReadRepository implements ReturnReadRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function find(GetReturn $query): ?array
    {
        $row = $this->db->fetchAssociative(
            'SELECT id, order_id, status, reason, requested_at, decided_at, decision_reason, inspected_at
             FROM return_requests WHERE id = ? AND owner_hash = ?',
            [$query->id, $query->ownerHash],
        );
        return $this->withLines($row);
    }

    public function findForAdmin(GetAdminReturn $query): ?array
    {
        $row = $this->withLines($this->db->fetchAssociative(
            'SELECT id, order_id, status, reason, requested_at, decided_at, decision_actor, decision_reason, inspected_at, inspection_actor
             FROM return_requests WHERE id = ?',
            [$query->id],
        ));
        if ($row === null) {
            return null;
        }

        $allocation = $this->db->fetchAssociative(
            'SELECT cents, currency, line_amounts, allocated_at, confirmed_at, payment_version FROM return_refund_allocations WHERE return_id = ?',
            [$query->id],
        );
        $row['refund_allocation'] = $allocation === false ? null : [
            'cents' => (int) $allocation['cents'],
            'currency' => $allocation['currency'],
            'line_amounts' => json_decode($allocation['line_amounts'], false, 512, JSON_THROW_ON_ERROR),
            'allocated_at' => $allocation['allocated_at'],
            'confirmed_at' => $allocation['confirmed_at'],
            'payment_version' => $allocation['payment_version'] === null ? null : (int) $allocation['payment_version'],
        ];

        return $row;
    }

    public function listForAdmin(ListReturns $query): array
    {
        $parameters = ['limit' => $query->limit + 1, 'offset' => $query->offset];
        $types = ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER];
        $sql = 'SELECT id, order_id, status, requested_at, decided_at FROM return_requests';
        if ($query->status !== null) {
            $sql .= ' WHERE status = :status';
            $parameters['status'] = $query->status->value;
        }

        return $this->db->fetchAllAssociative(
            $sql.' ORDER BY requested_at DESC, id DESC LIMIT :limit OFFSET :offset',
            $parameters,
            $types,
        );
    }

    public function listForOrder(ListOrderReturns $query): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT r.id, r.status, r.reason, r.requested_at, r.decision_reason,
                    CASE WHEN a.cents > 0 THEN a.confirmed_at END AS refund_confirmed_at
             FROM return_requests r LEFT JOIN return_refund_allocations a ON a.return_id = r.id
             WHERE r.order_id = :order_id AND r.owner_hash = :owner
             ORDER BY r.requested_at DESC, r.id DESC LIMIT :limit OFFSET :offset',
            [
                'order_id' => $query->orderId,
                'owner' => $query->ownerHash,
                'limit' => ListOrderReturns::PAGE_SIZE + 1,
                'offset' => $query->offset,
            ],
            ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER],
        );
    }

    /** @param array<string, mixed>|false $row
     *  @return array<string, mixed>|null
     */
    private function withLines(array|false $row): ?array
    {
        if ($row === false) {
            return null;
        }

        $row['lines'] = $this->db->fetchAllAssociative(
            'SELECT order_line_id, quantity, received_quantity, accepted_quantity,
                    received_quantity - accepted_quantity AS rejected_quantity
             FROM return_lines WHERE return_id = ? ORDER BY order_line_id',
            [$row['id']],
        );
        return $row;
    }
}
