<?php
declare(strict_types=1);
namespace App\Procurement\Domain;
final class ReceiptLines
{
    public static function normalize(array $lines): array
    {
        if (!array_is_list($lines)||count($lines)<1||count($lines)>100) throw new \InvalidArgumentException('Invalid receipt lines');
        $result=[];
        foreach ($lines as $line) {
            if (!is_array($line)) throw new \InvalidArgumentException('Invalid receipt line');
            $id=PurchaseOrder::uuid($line['product_id']??null);
            $qty=$line['quantity']??null;
            if (isset($result[$id])||!is_int($qty)||$qty<1||$qty>999) throw new \InvalidArgumentException('Invalid receipt quantity or duplicate product');
            $result[$id]=$qty;
        }
        ksort($result);
        return $result;
    }
}
