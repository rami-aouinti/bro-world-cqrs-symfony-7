<?php
declare(strict_types=1);
namespace App\Catalog\Domain;
final class VariantRules {
 public static function text(mixed $v,int $max=160):string {
  if(!is_string($v)||trim($v)===''||mb_strlen(trim($v))>$max)throw new \InvalidArgumentException('Invalid text');
  return trim($v);
 }
 public static function code(mixed $v):string {
  $v=self::text($v,80);if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$v))throw new \InvalidArgumentException('Invalid code');return $v;
 }
 public static function combination(array $options):string {
  if(!$options||count($options)>20)throw new \InvalidArgumentException('Choose between 1 and 20 options');
  sort($options,SORT_STRING);return hash('sha256',implode(':',$options));
 }
}
