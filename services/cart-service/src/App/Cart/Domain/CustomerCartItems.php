<?php
declare(strict_types=1);
namespace App\Cart\Domain;
final class CustomerCartItems {
 public static function validate(mixed $items):array{
  if(!is_array($items)||!array_is_list($items)||count($items)>10)throw new \InvalidArgumentException('Invalid cart');
  $out=[];
  foreach($items as $item){
   if(!is_array($item))throw new \InvalidArgumentException('Invalid cart item');
   $id=Cart::uuid($item['id']??null);$quantity=$item['quantity']??null;
   if(isset($out[$id])||!is_int($quantity)||$quantity<1||$quantity>99)throw new \InvalidArgumentException('Invalid cart quantity');
   $out[$id]=['id'=>$id,'quantity'=>$quantity];
  }
  ksort($out);
  return array_values($out);
 }
}
