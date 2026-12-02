<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final readonly class DhlShipmentTrackingProvider extends AbstractShipmentTrackingProvider
{
    public function __construct()
    {
        parent::__construct('https://www.dhl.de/de/privatkunden/dhl-sendungsverfolgung.html?piececode=');
    }

    protected function carrierNames(): array
    {
        return ['dhl', 'dhl paket'];
    }
}
