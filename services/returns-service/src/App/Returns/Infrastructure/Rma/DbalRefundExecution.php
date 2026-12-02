<?php

declare(strict_types=1);

namespace App\Returns\Infrastructure\Rma;

use App\Returns\Application\Rma\ExecuteRefund;
use App\Returns\Application\Rma\PaymentRefundGateway;
use App\Returns\Application\Rma\RefundExecution;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class DbalRefundExecution implements RefundExecution
{
    public function __construct(private Connection $db, private PaymentRefundGateway $payment)
    {
    }

    public function execute(ExecuteRefund $command): void
    {
        $allocation = $this->db->fetchAssociative(
            'SELECT a.order_id, a.cents, a.confirmed_at
             FROM return_requests r LEFT JOIN return_refund_allocations a ON a.return_id = r.id
             WHERE r.id = ?',
            [$command->returnId],
        );
        if ($allocation === false) {
            throw new \OutOfBoundsException('Return not found.');
        }
        if ($allocation['order_id'] === null) {
            throw new \DomainException('Allocate a refund before executing it.');
        }
        if ($allocation['confirmed_at'] !== null) {
            return;
        }

        $cents = (int) $allocation['cents'];
        $version = null;
        if ($cents > 0) {
            $operationId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:returns:refund:'.$command->returnId)->toString();
            $version = $this->payment->refund($allocation['order_id'], $operationId, $cents, $command->authorization);
        }

        $this->db->executeStatement(
            'UPDATE return_refund_allocations
             SET confirmed_at = UTC_TIMESTAMP(6), payment_version = ?
             WHERE return_id = ? AND confirmed_at IS NULL',
            [$version, $command->returnId],
        );
    }
}
