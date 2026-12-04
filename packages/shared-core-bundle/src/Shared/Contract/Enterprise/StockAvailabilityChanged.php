<?php
declare(strict_types=1);
namespace App\Shared\Contract\Enterprise;
final readonly class StockAvailabilityChanged
{
    public const ROUTING_KEY='inventory.availability.changed.v1';
    public function __construct(public string $productId,public int $version,public int $available,public bool $closed) {}
}
