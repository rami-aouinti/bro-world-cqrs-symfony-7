<?php
declare(strict_types=1);
namespace App\Shipping\Domain;
final class ShipmentTransitionPolicy
{
    public const APPLY='apply'; public const DEFER='defer'; public const IGNORE='ignore';
    public function evaluate(?string $current, string $next): string {
        if ($current === $next) return self::APPLY;
        return match ([$current,$next]) {
            [null,'preparing'], ['preparing','shipped'], ['shipped','delivered'] => self::APPLY,
            [null,'shipped'], [null,'delivered'], ['preparing','delivered'] => self::DEFER,
            default => self::IGNORE,
        };
    }
}
