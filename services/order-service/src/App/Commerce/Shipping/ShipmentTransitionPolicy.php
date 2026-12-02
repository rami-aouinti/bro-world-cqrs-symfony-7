<?php
declare(strict_types=1);

namespace App\Commerce\Shipping;

final class ShipmentTransitionPolicy
{
    public const APPLY = 'apply';
    public const DEFER = 'defer';
    public const IGNORE = 'ignore';

    private const RANKS = [
        'preparing' => 1,
        'shipped' => 2,
        'delivered' => 3,
    ];

    public function evaluate(?string $current, string $target): string
    {
        if (!isset(self::RANKS[$target]) || ($current !== null && !isset(self::RANKS[$current]))) {
            return self::IGNORE;
        }

        if ($current === $target) {
            return self::APPLY;
        }

        $currentRank = $current === null ? 0 : (self::RANKS[$current] ?? -1);
        $targetRank = self::RANKS[$target];

        if ($targetRank === $currentRank + 1) {
            return self::APPLY;
        }

        if ($targetRank > $currentRank + 1) {
            return self::DEFER;
        }

        return self::IGNORE;
    }
}
