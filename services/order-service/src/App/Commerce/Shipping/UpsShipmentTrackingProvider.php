<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final readonly class UpsShipmentTrackingProvider extends AbstractShipmentTrackingProvider
{
    public function __construct()
    {
        parent::__construct('https://www.ups.com/track?tracknum=');
    }

    protected function carrierNames(): array
    {
        return ['ups'];
    }
}
