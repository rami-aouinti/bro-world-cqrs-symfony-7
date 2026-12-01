<?php
declare(strict_types=1);
namespace App\Catalog\Application\Content;
final class ProductSeo {
 public static function slug(string $name):string{
  $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$name);
  $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($ascii===false?'':$ascii))??'','-');
  return rtrim(substr($slug,0,100),'-')?:'product';
 }
 public static function path(string $id,string $name):string{return '/products/'.$id.'/'.self::slug($name);}
 public static function origin():string{
  $origin=getenv('SHOP_PUBLIC_ORIGIN')?:'http://localhost:5173';
  if(!preg_match('~^https?://[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$~D',$origin))throw new \RuntimeException('Invalid SHOP_PUBLIC_ORIGIN');
  return $origin;
 }
}
