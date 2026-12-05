<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterToken;
use PHPUnit\Framework\TestCase;
final class NewsletterTokenTest extends TestCase {
 public function testPurposeBinding():void{$id='00000000-0000-4000-8000-000000000001';$nonce=str_repeat('a',64);$secret=str_repeat('s',32);$token=NewsletterToken::issue($id,$nonce,'confirm',$secret);self::assertSame([$id,$nonce],NewsletterToken::parse($token,'confirm',$secret));$this->expectException(\InvalidArgumentException::class);NewsletterToken::parse($token,'unsubscribe',$secret);}
}
