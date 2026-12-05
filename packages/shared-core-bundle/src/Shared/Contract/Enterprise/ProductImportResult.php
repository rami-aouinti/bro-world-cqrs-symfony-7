<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class ProductImportResult
{
    public function __construct(public string $requestId,public string $connectionId,public string $externalId,public string $status,public ?string $productId,public ?string $reason){}
    public function routingKey(): string {return 'enterprise.integration.product_import_result.v1';}
}
