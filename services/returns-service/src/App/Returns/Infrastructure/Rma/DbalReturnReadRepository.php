<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\GetReturn;
use App\Returns\Application\Rma\ReturnReadRepository;
use Doctrine\DBAL\Connection;

final readonly class DbalReturnReadRepository implements ReturnReadRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function find(GetReturn $query): ?array
    {
        $row = $this->db->fetchAssociative(
            'SELECT id, order_id, status, reason, requested_at, decided_at, decision_reason
             FROM return_requests WHERE id = ? AND owner_hash = ?',
            [$query->id, $query->ownerHash],
        );
        if ($row === false) {
            return null;
        }

        $row['lines'] = $this->db->fetchAllAssociative(
            'SELECT order_line_id, quantity FROM return_lines WHERE return_id = ? ORDER BY order_line_id',
            [$row['id']],
        );
        return $row;
    }
}
