<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class PriceChangeRequested
{
    public function __construct(public string $eventId,public string $connectionId,public string $externalId,public string $productId,public int $expectedVersion,public int $expectedCents,public int $newCents,public string $currency){}
    public function routingKey():string{return 'enterprise.integration.price_change_requested.v1';}
}
