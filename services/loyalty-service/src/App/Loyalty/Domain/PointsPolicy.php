<?php
declare(strict_types=1);
namespace App\Loyalty\Domain;

/** Demo policy: one point per full EUR of net captured funds. */
final class PointsPolicy
{
    public static function calculate(string $currency,int $captured,int $refunded): int
    {
        if ($captured<0 || $refunded<0) throw new \InvalidArgumentException('Negative movement totals');
        return $currency==='EUR' ? intdiv(max(0,$captured-$refunded),100) : 0;
    }
}
