<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final readonly class DpdShipmentTrackingProvider extends AbstractShipmentTrackingProvider
{
    public function __construct()
    {
        parent::__construct('https://tracking.dpd.de/status/de_DE/parcel/');
    }

    protected function carrierNames(): array
    {
        return ['dpd'];
    }
}
