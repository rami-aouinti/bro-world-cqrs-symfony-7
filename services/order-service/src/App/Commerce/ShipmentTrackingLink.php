<?php
declare(strict_types=1);

namespace App\Commerce;

/**
 * Builds safe links to carrier-operated public tracking pages.
 *
 * This deliberately does not pretend to fetch live carrier events. Carrier API
 * synchronization belongs in dedicated authenticated provider adapters.
 */
final class ShipmentTrackingLink
{
    private const CARRIERS = [
        'dhl' => 'https://www.dhl.de/de/privatkunden/dhl-sendungsverfolgung.html?piececode=',
        'dhl paket' => 'https://www.dhl.de/de/privatkunden/dhl-sendungsverfolgung.html?piececode=',
        'dpd' => 'https://tracking.dpd.de/status/de_DE/parcel/',
        'ups' => 'https://www.ups.com/track?tracknum=',
        'gls' => 'https://gls-group.com/DE/de/paketverfolgung?match=',
        'hermes' => 'https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#/',
    ];

    public static function forCarrier(?string $carrier, ?string $trackingNumber): ?string
    {
        if ($carrier === null || $trackingNumber === null || trim($trackingNumber) === '') {
            return null;
        }

        $key = mb_strtolower(trim($carrier));
        $baseUrl = self::CARRIERS[$key] ?? null;

        return $baseUrl === null ? null : $baseUrl . rawurlencode(trim($trackingNumber));
    }
}
