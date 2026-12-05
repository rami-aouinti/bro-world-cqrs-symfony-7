<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class StockAdjustmentResult
{
    public function __construct(public string $requestId,public string $productId,public string $status,public ?string $reason,public ?int $version){}
    public function routingKey():string{return 'enterprise.integration.stock_adjustment_result.v1';}
}
