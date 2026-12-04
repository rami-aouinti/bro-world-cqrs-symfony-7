<?php
declare(strict_types=1);
namespace App\Commerce;

final class CouponDiscount
{
    public static function calculate(int $subtotal, string $kind, int $amount): int
    {
        if ($subtotal < 0 || $amount < 1 || !in_array($kind, ['percent', 'fixed'], true) || ($kind === 'percent' && $amount > 99)) {
            throw new \InvalidArgumentException('Invalid discount parameters');
        }
        if ($subtotal <= 1) return 0;
        // Split the multiplication to avoid integer overflow.
        $discount = $kind === 'percent'
            ? intdiv($subtotal, 100) * $amount + intdiv(($subtotal % 100) * $amount, 100)
            : $amount;
        return min($subtotal - 1, $discount);
    }
}
