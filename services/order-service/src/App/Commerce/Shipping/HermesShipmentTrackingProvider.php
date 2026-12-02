<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final readonly class HermesShipmentTrackingProvider extends AbstractShipmentTrackingProvider
{
    public function __construct()
    {
        parent::__construct('https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#/');
    }

    protected function carrierNames(): array
    {
        return ['hermes'];
    }
}
