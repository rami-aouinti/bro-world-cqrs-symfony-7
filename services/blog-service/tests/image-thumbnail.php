<?php
declare(strict_types=1);
require __DIR__.'/../src/App/Blog/Application/ImageThumbnail.php';
use App\Blog\Application\ImageThumbnail;
if(!function_exists('imagewebp'))throw new RuntimeException('GD WebP required');
$im=imagecreatetruecolor(800,400);ob_start();imagepng($im);$bytes=ob_get_clean();
foreach([320=>[320,160],640=>[640,320],1280=>[800,400]] as $width=>$expected){
 $data=ImageThumbnail::create($bytes,$width);$info=$data===null?false:getimagesizefromstring($data);
 if(!$info||[$info[0],$info[1]]!==$expected||$info['mime']!=='image/webp')throw new RuntimeException('Invalid variant '.$width);
}
if(ImageThumbnail::create('bad',320)!==null||ImageThumbnail::create($bytes,42)!==null)throw new RuntimeException('Invalid inputs accepted');
echo "Thumbnail tests passed\n";
