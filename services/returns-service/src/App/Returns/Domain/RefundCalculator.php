<?php

declare(strict_types=1);

namespace App\Returns\Domain;

final class RefundCalculator
{
    /**
     * @param array<string, array{unit_cents: int, quantity: int}> $purchased
     * @param array<string, int> $accepted Units accepted in this return.
     * @param array<string, int> $previous Units already allocated to earlier refunds.
     * @return array{cents: int, lines: array<string, int>}
     */
    public function quote(array $purchased, int $capturedCents, array $accepted, array $previous = []): array
    {
        if ($purchased === [] || $capturedCents < 0
            || array_diff_key($accepted, $purchased) !== [] || array_diff_key($previous, $purchased) !== []
        ) {
            throw new \InvalidArgumentException('Invalid refund pricing snapshot or line reference.');
        }

        ksort($purchased, SORT_STRING);
        $gross = 0;
        $lineTotals = [];
        foreach ($purchased as $id => $line) {
            $quantity = $line['quantity'];
            $unitCents = $line['unit_cents'];
            if ($quantity < 1 || $unitCents < 0 || $unitCents > intdiv(PHP_INT_MAX - $gross, $quantity)) {
                throw new \InvalidArgumentException('Invalid purchased quantity or price.');
            }
            $lineTotals[$id] = $quantity * $unitCents;
            $gross += $lineTotals[$id];
        }

        if ($capturedCents > $gross || ($gross > 0 && $capturedCents > intdiv(PHP_INT_MAX, $gross))) {
            throw new \InvalidArgumentException('Captured amount does not fit the supported pricing snapshot.');
        }

        $prefix = 0;
        $allocated = 0;
        $refunds = [];
        foreach ($purchased as $id => $line) {
            $prefix += $lineTotals[$id];
            // Cumulative allocation makes all line totals add up to the captured amount.
            $next = $gross === 0 ? 0 : intdiv($capturedCents * $prefix, $gross);
            $net = $next - $allocated;
            $allocated = $next;

            $quantity = $line['quantity'];
            $count = $accepted[$id] ?? 0;
            $used = $previous[$id] ?? 0;
            if ($count < 0 || $used < 0 || $used > $quantity || $count > $quantity - $used) {
                throw new \DomainException('Refund units exceed the remaining purchased quantity.');
            }
            if ($count === 0) {
                continue;
            }

            // Give the first units the remainder cents so consecutive partial refunds never lose them.
            $remainder = $net % $quantity;
            $refunds[$id] = intdiv($net, $quantity) * $count
                + min($remainder, $used + $count) - min($remainder, $used);
        }

        return ['cents' => array_sum($refunds), 'lines' => $refunds];
    }
}
