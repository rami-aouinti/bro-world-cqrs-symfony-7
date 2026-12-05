<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class PriceChangeResult
{
    public function __construct(public string $requestId,public string $productId,public string $status,public ?string $reason,public ?int $version){}
    public function routingKey():string{return 'enterprise.integration.price_change_result.v1';}
}
