<?php

declare(strict_types=1);

namespace App\Billing\Domain\CreditNote;

final class CreditAllocation
{
    /** @param array<string, mixed> $line @return array{net_minor: int, tax_minor: int} */
    public static function calculate(array $line, int $alreadyCredited, int $requested): array
    {
        if ($requested < 1 || $requested > (int) $line['net_minor'] - $alreadyCredited) {
            throw new \DomainException('Credit exceeds the remaining amount for the invoice line');
        }

        $rate = (int) $line['tax_basis_points'];
        $previousTax = intdiv($alreadyCredited * $rate + 5000, 10000);
        $cumulativeTax = intdiv(($alreadyCredited + $requested) * $rate + 5000, 10000);

        return ['net_minor' => $requested, 'tax_minor' => $cumulativeTax - $previousTax];
    }
}
