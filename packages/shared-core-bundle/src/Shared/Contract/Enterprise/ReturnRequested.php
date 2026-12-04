<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class ReturnRequested
{
    public const ROUTING_KEY='returns.requested.v1';
    public function __construct(public string $returnId,public string $orderId,public string $ownerHash) {}
}
