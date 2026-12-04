<?php
declare(strict_types=1);
namespace App\Recommendation\Domain;

use Ramsey\Uuid\Uuid;

final class CoPurchasePairs
{
    /** @return list<array{string,string}> */
    public static function fromLines(array $lines): array
    {
        if (!array_is_list($lines) || count($lines)>10) {
            throw new \InvalidArgumentException('Invalid order lines');
        }
        $ids=[];
        foreach ($lines as $line) {
            if (!is_array($line) || !is_string($line['productId']??null) || !Uuid::isValid($line['productId'])
                || !is_int($line['units']??null) || $line['units']<1 || $line['units']>99) {
                throw new \InvalidArgumentException('Invalid order line');
            }
            $ids[strtolower($line['productId'])]=true;
        }
        $products=array_keys($ids);
        sort($products);
        $pairs=[];
        foreach ($products as $a) {
            foreach ($products as $b) {
                if ($a!==$b) $pairs[]=[$a,$b];
            }
        }
        return $pairs;
    }
}
