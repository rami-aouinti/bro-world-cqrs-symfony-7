<?php
declare(strict_types=1);
namespace App\Shipping\Provider;
final class HermesShipmentTrackingProvider extends AbstractShipmentTrackingProvider { protected function carrierNames(): array { return ['Hermes']; } protected function trackingBaseUrl(): string { return 'https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#'; } }
