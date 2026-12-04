<?php
declare(strict_types=1);
namespace App\Shared\Contract\Commerce;

final readonly class OrderLoyaltyLinked
{
    public const ROUTING_KEY='order.loyalty.linked.v1';
    public function __construct(public string $orderId, public string $ownerHash, public string $currency) {}
}
