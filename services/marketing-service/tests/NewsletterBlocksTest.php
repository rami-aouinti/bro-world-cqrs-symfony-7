<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterBlocks;
use PHPUnit\Framework\TestCase;
final class NewsletterBlocksTest extends TestCase {
 public function testEscapesText():void{$html=NewsletterBlocks::render([['type'=>'text','text'=>'<script>alert(1)</script>']],'en');self::assertStringNotContainsString('<script>',$html);self::assertStringContainsString('&lt;script&gt;',$html);}
 public function testRejectsUnsafeUrl():void{$this->expectException(\InvalidArgumentException::class);NewsletterBlocks::validate([['type'=>'button','text'=>'Click','url'=>'javascript:alert(1)']]);}
 public function testPlainFallback():void{self::assertSame('Shop https://example.com',NewsletterBlocks::plain([['type'=>'button','text'=>'Shop','url'=>'https://example.com']]));}
}
