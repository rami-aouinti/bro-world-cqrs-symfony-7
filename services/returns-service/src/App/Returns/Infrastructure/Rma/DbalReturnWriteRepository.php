<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\DecideReturn;
use App\Returns\Application\Rma\InspectReturn;
use App\Returns\Application\Rma\RequestReturn;
use App\Returns\Application\Rma\ReturnWriteRepository;
use App\Returns\Domain\ReturnLine;
use App\Returns\Domain\ReturnRequest;
use App\Returns\Domain\ReturnStatus;
use Doctrine\DBAL\Connection;

final readonly class DbalReturnWriteRepository implements ReturnWriteRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function create(RequestReturn $command): void
    {
        $request = $command->request;
        if ($request->status() !== ReturnStatus::Requested || !preg_match('/^[a-f0-9]{64}$/D', $command->ownerHash)) {
            throw new \InvalidArgumentException('A new return requires a valid owner and no decision.');
        }

        $quantities = [];
        foreach ($request->lines as $line) {
            if (strlen($line->orderLineId) > 191 || $line->quantity > 4_294_967_295) {
                throw new \InvalidArgumentException('Return line exceeds storage limits.');
            }
            $quantities[$line->orderLineId] = $line->quantity;
        }
        ksort($quantities, SORT_STRING);
        $hash = hash('sha256', json_encode(
            [$request->orderId, $command->ownerHash, $request->reason, $quantities],
            JSON_THROW_ON_ERROR,
        ));

        $this->db->transactional(function () use ($command, $request, $quantities, $hash): void {
            $this->lockOrder($request->orderId);
            $previous = $this->db->fetchOne('SELECT request_hash FROM return_requests WHERE id = ?', [$request->id]);
            if ($previous !== false) {
                if ($previous !== $hash) {
                    throw new \DomainException('Return identifier already used with a different request.');
                }

                return;
            }

            $reserved = $this->db->fetchAllKeyValue(
                'SELECT l.order_line_id, SUM(l.quantity)
                 FROM return_lines l JOIN return_requests r ON r.id = l.return_id
                 WHERE r.order_id = ? AND r.status IN (?, ?, ?) GROUP BY l.order_line_id',
                [$request->orderId, ReturnStatus::Requested->value, ReturnStatus::Approved->value, ReturnStatus::Inspected->value],
            );
            foreach ($quantities as $lineId => $quantity) {
                $ordered = $command->orderedQuantities[$lineId] ?? 0;
                if ($quantity > $ordered - (int) ($reserved[$lineId] ?? 0)) {
                    throw new \DomainException('Requested quantity exceeds the available quantity for this order line.');
                }
            }

            $this->db->insert('return_requests', [
                'id' => $request->id,
                'order_id' => $request->orderId,
                'owner_hash' => $command->ownerHash,
                'status' => ReturnStatus::Requested->value,
                'reason' => $request->reason,
                'requested_at' => self::utc($request->requestedAt),
                'request_hash' => $hash,
            ]);
            $this->db->insert('return_support_outbox',['return_id'=>$request->id,'order_id'=>$request->orderId,'owner_hash'=>$command->ownerHash]);
            foreach ($request->lines as $line) {
                $this->db->insert('return_lines', [
                    'return_id' => $request->id,
                    'order_line_id' => $line->orderLineId,
                    'quantity' => $line->quantity,
                ]);
            }
        });
    }

    public function decide(DecideReturn $command): void
    {
        $orderId = $this->db->fetchOne('SELECT order_id FROM return_requests WHERE id = ?', [$command->id]);
        if ($orderId === false) {
            throw new \OutOfBoundsException('Return request not found.');
        }

        $this->db->transactional(function () use ($command, $orderId): void {
            $this->lockOrder($orderId);
            $row = $this->db->fetchAssociative('SELECT * FROM return_requests WHERE id = ? FOR UPDATE', [$command->id]);
            if ($row === false) {
                throw new \OutOfBoundsException('Return request not found.');
            }

            $decision = $command->decision;
            if ($row['status'] !== ReturnStatus::Requested->value) {
                if (($row['status'] === $decision->status->value
                    || ($row['status'] === ReturnStatus::Inspected->value && $decision->status === ReturnStatus::Approved)) && $row['decision_actor'] === $decision->actorId
                    && $row['decision_reason'] === $decision->reason
                ) {
                    return;
                }
                throw new \DomainException('The return already has a decision.');
            }

            $lines = $this->db->fetchAllAssociative(
                'SELECT order_line_id, quantity FROM return_lines WHERE return_id = ?',
                [$row['id']],
            );
            $request = ReturnRequest::request(
                $row['id'],
                $row['order_id'],
                array_map(static fn (array $line): ReturnLine => new ReturnLine($line['order_line_id'], (int) $line['quantity']), $lines),
                $row['reason'],
                new \DateTimeImmutable($row['requested_at'], new \DateTimeZone('UTC')),
            );
            $request->recordDecision($decision);
            $this->db->update('return_requests', [
                'status' => $request->status()->value,
                'decided_at' => self::utc($decision->at),
                'decision_actor' => $decision->actorId,
                'decision_reason' => $decision->reason,
            ], ['id' => $request->id]);
        });
    }

    public function inspect(InspectReturn $command): void
    {
        $results = $command->lines;
        ksort($results, SORT_STRING);
        $hash = hash('sha256', json_encode([$command->actor, $results], JSON_THROW_ON_ERROR));

        $this->db->transactional(function () use ($command, $results, $hash): void {
            $row = $this->db->fetchAssociative(
                'SELECT status, decided_at, inspection_hash FROM return_requests WHERE id = ? FOR UPDATE',
                [$command->id],
            );
            if ($row === false) {
                throw new \OutOfBoundsException('Return request not found.');
            }
            if ($row['inspection_hash'] === $hash) {
                return;
            }
            if ($row['status'] !== ReturnStatus::Approved->value || self::utc($command->at) < $row['decided_at']) {
                throw new \DomainException('Only approved returns can be inspected after approval.');
            }

            $requested = $this->db->fetchAllKeyValue(
                'SELECT order_line_id, quantity FROM return_lines WHERE return_id = ?',
                [$command->id],
            );
            if (count($requested) !== count($results)) {
                throw new \DomainException('Inspection must cover each requested line.');
            }

            foreach ($results as $lineId => $line) {
                if (!isset($requested[$lineId]) || $line->received > (int) $requested[$lineId]) {
                    throw new \DomainException('Received quantity exceeds the requested quantity or refers to an unknown line.');
                }

                $this->db->update('return_lines', [
                    'received_quantity' => $line->received,
                    'accepted_quantity' => $line->accepted,
                ], ['return_id' => $command->id, 'order_line_id' => $lineId]);
            }

            $this->db->update('return_requests', [
                'status' => ReturnStatus::Inspected->value,
                'inspected_at' => self::utc($command->at),
                'inspection_actor' => $command->actor,
                'inspection_hash' => $hash,
            ], ['id' => $command->id]);
        });
    }

    private function lockOrder(string $orderId): void
    {
        $this->db->executeStatement(
            'INSERT INTO return_order_locks (order_id) VALUES (?) ON DUPLICATE KEY UPDATE order_id = order_id',
            [$orderId],
        );
    }

    private static function utc(\DateTimeImmutable $at): string
    {
        return $at->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }
}
