<?php
declare(strict_types=1);
namespace App\Catalog\Domain;
final class PromotionPrice {
 public static function calculate(int $base,string $kind,int $amount):int {
  if($base<1||$amount<1||!in_array($kind,['percent','fixed'],true)||($kind==='percent'&&$amount>99))throw new \InvalidArgumentException('Invalid promotion');
  $discount=$kind==='fixed'?$amount:intdiv($base,100)*$amount+intdiv(($base%100)*$amount,100);
  return max(1,$base-$discount);
 }
}
