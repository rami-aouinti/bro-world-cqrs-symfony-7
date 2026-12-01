<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Application\Media\ImageProcessor;
use PHPUnit\Framework\TestCase;
final class ImageProcessorTest extends TestCase {
 public function testWebpVariantsPreserveAspectRatio():void{
  if(!function_exists('imagewebp'))self::markTestSkipped('GD WebP required');
  $img=imagecreatetruecolor(800,400);imagefill($img,0,0,imagecolorallocate($img,40,120,200));
  ob_start();imagepng($img);$data=ob_get_clean();
  $variants=iterator_to_array((new ImageProcessor())->variants($data));
  self::assertSame(['thumbnail','medium','large'],array_keys($variants));
  foreach(['thumbnail'=>[150,75],'medium'=>[600,300],'large'=>[800,400]] as $name=>$expected){
   $v=$variants[$name];self::assertSame($expected,[$v['width'],$v['height']]);
   $info=getimagesizefromstring($v['data']);self::assertSame('image/webp',$info['mime']);self::assertSame($expected,[$info[0],$info[1]]);
  }
 }
 public function testInvalidImageRejected():void{
  if(!function_exists('imagewebp'))self::markTestSkipped('GD WebP required');
  $this->expectException(\RuntimeException::class);iterator_to_array((new ImageProcessor())->variants('invalid'));
 }
}
