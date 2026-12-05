<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class StockAdjustmentRequested
{
    public function __construct(public string $eventId,public string $connectionId,public string $externalId,public string $productId,public int $expectedVersion,public int $expectedOnHand,public int $newOnHand){}
    public function routingKey():string{return 'enterprise.integration.stock_adjustment_requested.v1';}
}
