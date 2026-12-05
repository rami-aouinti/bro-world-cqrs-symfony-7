<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterConsent;
use PHPUnit\Framework\TestCase;
final class NewsletterConsentTest extends TestCase {
 public function testExplicitConsent():void{self::assertSame(['email'=>'user@example.com','locale'=>'de'],NewsletterConsent::request(['email'=>'User@example.com','locale'=>'de','consent'=>true,'consent_version'=>'newsletter-v1']));}
 public function testConsentRequired():void{$this->expectException(\InvalidArgumentException::class);NewsletterConsent::request(['email'=>'user@example.com','consent'=>false]);}
 public function testWrongVersion():void{$this->expectException(\InvalidArgumentException::class);NewsletterConsent::request(['email'=>'user@example.com','consent'=>true,'consent_version'=>'old']);}
}
