<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterSegment;
use PHPUnit\Framework\TestCase;
final class NewsletterSegmentTest extends TestCase {
 public function testBoundary():void{
  self::assertSame([' AND s.confirmed_at>=?',['2026-11-05 12:00:00']],NewsletterSegment::condition('recent','2026-12-05 12:00:00'));
  self::assertSame([' AND s.confirmed_at<?',['2026-11-05 12:00:00']],NewsletterSegment::condition('established','2026-12-05 12:00:00'));
 }
 public function testInvalid():void{$this->expectException(\InvalidArgumentException::class);NewsletterSegment::validate('invalid');}
}
