<?php
declare(strict_types=1);
namespace App\Shared\Contract\Commerce;
final readonly class CustomerPurchaseRecorded {
 public const ROUTING_KEY='order.customer_purchase_recorded.v1';
 public function __construct(public string $orderId,public string $ownerHash,public string $currency,public int $amountMinor,public string $createdAt,public string $paidAt,public array $items){}
}
