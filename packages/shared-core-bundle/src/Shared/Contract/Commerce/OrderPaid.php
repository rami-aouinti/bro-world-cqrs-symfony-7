<?php
declare(strict_types=1);
namespace App\Shared\Contract\Commerce;
/**
 * Cross-service contract emitted once an order is successfully paid.
 * Keep this payload intentionally small and version-compatible.
 */
final readonly class OrderPaid
{
    /** @param array<string, string> $shippingAddress */
    public function __construct(
        public string $orderId,
        public array $shippingAddress,
        public string $paidAt,
    ) {}
}
