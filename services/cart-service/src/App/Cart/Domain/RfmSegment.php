<?php

declare(strict_types=1);

namespace App\Cart\Domain;

enum RfmSegment: string
{
    case Champions = 'champions';
    case Loyal = 'loyal';
    case NewBuyer = 'new_buyer';
    case AtRisk = 'at_risk';
    case Inactive = 'inactive';
    case Occasional = 'occasional';

    public static function classify(int $recencyDays, int $frequency, int $grossMinor, int $vipMinor): self
    {
        if ($recencyDays < 0 || $frequency < 1 || $grossMinor < 0 || $vipMinor < 1) {
            throw new \InvalidArgumentException('Invalid RFM counters');
        }

        return match (true) {
            $recencyDays >= 180 => self::Inactive,
            $recencyDays >= 90 => self::AtRisk,
            $recencyDays < 30 && $frequency >= 3 && $grossMinor >= $vipMinor => self::Champions,
            $frequency >= 3 => self::Loyal,
            $recencyDays < 30 && $frequency === 1 => self::NewBuyer,
            default => self::Occasional,
        };
    }
}
