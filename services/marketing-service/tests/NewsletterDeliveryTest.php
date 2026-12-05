<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Infrastructure\NewsletterDelivery;
use PHPUnit\Framework\TestCase;
final class NewsletterDeliveryTest extends TestCase {
 public function testBackoff():void{self::assertSame(30,NewsletterDelivery::delay(1));self::assertSame(60,NewsletterDelivery::delay(2));self::assertSame(3600,NewsletterDelivery::delay(100));}
}
