<?php

declare(strict_types=1);

namespace Tests;

use App\Returns\Application\Rma\ExecuteRefund;
use App\Returns\Application\Rma\OrderUnavailable;
use App\Returns\Application\Rma\PaymentRefundGateway;
use App\Returns\Infrastructure\Rma\DbalRefundExecution;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class RefundExecutionTest extends TestCase
{
    public function testRetryAfterLostConfirmationKeepsThePaymentOperationId(): void
    {
        $returnId = '4915af27-0f47-4a57-9024-68e9ea469a4d';
        $orderId = '349c2774-6cb2-4c54-9eb3-974dc4e56976';
        $allocation = ['order_id' => $orderId, 'cents' => '125', 'confirmed_at' => null];
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(3))->method('fetchAssociative')->willReturnOnConsecutiveCalls(
            $allocation,
            $allocation,
            array_replace($allocation, ['confirmed_at' => '2026-12-03 00:01:00']),
        );

        $versions = [];
        $operationId = Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:returns:refund:'.$returnId)->toString();
        $payment = $this->createMock(PaymentRefundGateway::class);
        $payment->expects(self::exactly(2))->method('refund')
            ->with($orderId, $operationId, 125, 'Bearer admin')
            ->willReturnCallback(static function (string $order, string $key) use (&$versions): int {
                if (!isset($versions[$key])) {
                    $versions[$key] = 4;
                    throw new OrderUnavailable('Payment committed before the response was lost.');
                }

                return $versions[$key];
            });

        $db->expects(self::once())->method('executeStatement')->with(
            self::stringContains('AND confirmed_at IS NULL'),
            [4, $returnId],
        )->willReturn(1);

        $executor = new DbalRefundExecution($db, $payment);
        $command = new ExecuteRefund($returnId, 'Bearer admin');
        try {
            $executor->execute($command);
            self::fail('A missing confirmation must be reported.');
        } catch (OrderUnavailable) {
            self::assertSame([$operationId => 4], $versions);
        }

        $executor->execute($command);
        $executor->execute($command);
        self::assertSame([$operationId => 4], $versions);
    }
}
