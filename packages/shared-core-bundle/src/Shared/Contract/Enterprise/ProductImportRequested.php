<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class ProductImportRequested
{
    public function __construct(public string $eventId,public string $connectionId,public string $externalId,public string $name,public string $sku,public string $description,public int $cents,public string $currency){}
    public function routingKey(): string {return 'enterprise.integration.product_import_requested.v1';}
}
