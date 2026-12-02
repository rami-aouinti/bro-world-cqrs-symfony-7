<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
interface ShipmentTrackingProviderInterface { public function supports(string $carrier): bool; public function trackingUrl(string $trackingNumber): ?string; }
