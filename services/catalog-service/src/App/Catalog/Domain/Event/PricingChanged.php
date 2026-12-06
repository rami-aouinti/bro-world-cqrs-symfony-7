<?php
declare(strict_types=1);
namespace App\Catalog\Domain\Event;
final readonly class PricingChanged
{
 public function __construct(public string $eventId,public string $productId,public string $eventType,public array $payload){}
}
