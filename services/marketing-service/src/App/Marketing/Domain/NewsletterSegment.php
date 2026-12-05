<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterSegment {
 public static function validate(mixed $value):string{
  if(!is_string($value)||!in_array($value,['all','recent','established'],true))throw new \InvalidArgumentException('Invalid segment');
  return $value;
 }
 /** Fixed boundary relative to immutable scheduled time, not worker clock. */
 public static function condition(string $segment,string $scheduled):array{
  $segment=self::validate($segment);
  if($segment==='all')return ['',[]];
  $cutoff=(new \DateTimeImmutable($scheduled,new \DateTimeZone('UTC')))->modify('-30 days')->format('Y-m-d H:i:s');
  return [$segment==='recent'?' AND s.confirmed_at>=?':' AND s.confirmed_at<?',[$cutoff]];
 }
}
