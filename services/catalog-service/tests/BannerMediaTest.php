<?php
declare(strict_types=1);
namespace Tests;
use App\Catalog\Application\Media\BannerMedia;
use PHPUnit\Framework\TestCase;
final class BannerMediaTest extends TestCase
{
 public function testRejectsNonImage():void{$this->expectException(\InvalidArgumentException::class);BannerMedia::decode(base64_encode(str_repeat('x',100)));}
 public function testRejectsOversize():void{$this->expectException(\InvalidArgumentException::class);BannerMedia::decode(str_repeat('A',1000001));}
 public function testAcceptsPng():void{$image=BannerMedia::decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aC3sAAAAASUVORK5CYII=');self::assertSame('image/png',$image['mime']);self::assertSame(1,$image['width']);}
}
