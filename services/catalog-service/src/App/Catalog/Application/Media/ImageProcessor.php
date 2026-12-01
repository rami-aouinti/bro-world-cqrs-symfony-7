<?php
declare(strict_types=1);
namespace App\Catalog\Application\Media;
final class ImageProcessor {
 public const SIZES=['thumbnail'=>150,'medium'=>600,'large'=>1200];
 public function variants(string $data):iterable{
  if(!function_exists('imagewebp'))throw new \RuntimeException('GD WebP unavailable');
  $info=@getimagesizefromstring($data);
  if(!$info||strlen($data)>750000||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true))throw new \RuntimeException('Invalid source image');
  $source=@imagecreatefromstring($data);if(!$source)throw new \RuntimeException('Cannot decode image');
  foreach(self::SIZES as $name=>$max){
   $scale=min(1,$max/max($info[0],$info[1]));$w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
   $target=imagecreatetruecolor($w,$h);if(!$target)throw new \RuntimeException('Cannot allocate image');
   imagealphablending($target,false);imagesavealpha($target,true);
   imagefill($target,0,0,imagecolorallocatealpha($target,0,0,0,127));
   if(!imagecopyresampled($target,$source,0,0,0,0,$w,$h,$info[0],$info[1]))throw new \RuntimeException('Resize failed');
   ob_start();try{$ok=imagewebp($target,null,82);$encoded=ob_get_contents();}finally{ob_end_clean();}
   if(!$ok||!is_string($encoded)||strlen($encoded)<12||substr($encoded,8,4)!=='WEBP')throw new \RuntimeException('WebP encoding failed');
   yield $name=>['data'=>$encoded,'width'=>$w,'height'=>$h];
  }
 }
}
