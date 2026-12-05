<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterExperiment{
 public static function weight(mixed $value):int{
  if(!is_int($value)||$value<10||$value>90)throw new \InvalidArgumentException('Variant B share must be 10–90 percent');
  return $value;
 }
 public static function variant(string $plan,string $subscriber,int $weight):string{
  self::weight($weight);
  // Stable across workers, retries and deployments; no personal email in assignment.
  $bucket=hexdec(substr(hash('sha256',$plan."\n".$subscriber),0,8))%10000;
  return $bucket<$weight*100?'B':'A';
 }
 public static function payload(array $snapshot,string $variant):array{
  if($variant==='A')return $snapshot;
  if($variant!=='B'||!is_array($snapshot['experiment']['variant_b']??null))throw new \RuntimeException('Missing experiment snapshot');
  $b=$snapshot['experiment']['variant_b'];
  if(($b['locale']??null)!==($snapshot['locale']??null))throw new \RuntimeException('Experiment language mismatch');
  return $b;
 }
}
