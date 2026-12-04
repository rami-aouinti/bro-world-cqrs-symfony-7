<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class GoodsReceived
{
    public const ROUTING_KEY='procurement.goods_received.v1';
    public function __construct(public string $receiptId,public string $orderId,public array $lines) {}
}
