<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final readonly class GlsShipmentTrackingProvider extends AbstractShipmentTrackingProvider
{
    public function __construct()
    {
        parent::__construct('https://gls-group.com/DE/de/paketverfolgung?match=');
    }

    protected function carrierNames(): array
    {
        return ['gls'];
    }
}
