<?php
declare(strict_types=1);
namespace App\Blog\Application;
final class ImageThumbnail
{
 public const WIDTHS=[320,640,1280];
 public static function create(string $bytes,int $width):?string
 {
  if(!in_array($width,self::WIDTHS,true)||!function_exists('imagewebp'))return null;
  $info=@getimagesizefromstring($bytes);
  if(!$info||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000)return null;
  $source=@imagecreatefromstring($bytes);
  if(!$source)return null;
  $w=min($width,$info[0]);$h=max(1,(int)round($info[1]*$w/$info[0]));
  $target=imagecreatetruecolor($w,$h);
  if(!$target)return null;
  imagealphablending($target,false);imagesavealpha($target,true);
  imagefill($target,0,0,imagecolorallocatealpha($target,0,0,0,127));
  if(!imagecopyresampled($target,$source,0,0,0,0,$w,$h,$info[0],$info[1]))return null;
  ob_start();
  try{$ok=imagewebp($target,null,82);$result=ob_get_contents();}finally{ob_end_clean();}
  return $ok&&is_string($result)&&$result!==''&&(@getimagesizefromstring($result)['mime']??null)==='image/webp'?$result:null;
 }
}
