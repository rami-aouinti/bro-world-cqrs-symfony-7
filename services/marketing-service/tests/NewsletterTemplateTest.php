<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterTemplate;
use PHPUnit\Framework\TestCase;
final class NewsletterTemplateTest extends TestCase {
 public function testValid():void{self::assertSame('de',NewsletterTemplate::validate(['name'=>'Winter','subject'=>'Sale','body'=>'Text','locale'=>'de'])['locale']);}
 public function testHeaderInjection():void{$this->expectException(\InvalidArgumentException::class);NewsletterTemplate::validate(['name'=>'Winter','subject'=>"Sale\nBcc: other@example.com",'body'=>'Text']);}
 public function testInvalidSchedule():void{$this->expectException(\InvalidArgumentException::class);NewsletterTemplate::schedule('2020-01-01T00:00:00Z');}
}
