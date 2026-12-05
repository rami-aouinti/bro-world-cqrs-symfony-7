<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class CampaignLink{
 public static function allowed(string $url,string $origin):bool{
  if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$origin)||!str_starts_with($url,$origin.'/')||strlen($url)>1024||preg_match('/[\x00-\x20\\\\]/',$url))return false;
  $p=parse_url($url);if($p===false||isset($p['user'],$p['pass'])||isset($p['query'])||isset($p['fragment']))return false;
  return (bool)preg_match('~^/(?:catalog|products/[a-zA-Z0-9_-]+|categories/[a-zA-Z0-9_-]+|brands/[a-zA-Z0-9_-]+)?/?$~D',$p['path']??'');
 }
 public static function id(string $plan,string $variant,int $index,string $destination):string{return hash('sha256',$plan."\n".$variant."\n".$index."\n".$destination);}
}
