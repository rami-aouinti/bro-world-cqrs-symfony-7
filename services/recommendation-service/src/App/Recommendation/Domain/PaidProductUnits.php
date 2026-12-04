<?php
declare(strict_types=1);
namespace App\Recommendation\Domain;

final class PaidProductUnits
{
    /** @return array<string,int> */
    public static function fromLines(array $lines): array
    {
        CoPurchasePairs::fromLines($lines);
        $units = [];
        foreach ($lines as $line) {
            $id = strtolower($line['productId']);
            $units[$id] = ($units[$id] ?? 0) + $line['units'];
        }
        ksort($units);
        return $units;
    }
}
