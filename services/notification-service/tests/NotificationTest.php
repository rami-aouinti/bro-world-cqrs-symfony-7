<?php
declare(strict_types=1);
namespace Tests;
use App\Notification\Domain\{NotificationFactory,EmailNotification,PushNotification};
use PHPUnit\Framework\TestCase;
final class NotificationTest extends TestCase {
 public function testEmail():void{$n=NotificationFactory::create(['channel'=>'email','recipient'=>'test@example.test','subject'=>'Welcome','body'=>'Hello']);self::assertInstanceOf(EmailNotification::class,$n);self::assertSame('email',$n->channel());self::assertSame('Hello',$n->payload()['body']);}
 public function testPush():void{$n=NotificationFactory::create(['channel'=>'push','recipient'=>'user-123','subject'=>'Order','body'=>'Ready']);self::assertInstanceOf(PushNotification::class,$n);self::assertSame('push',$n->channel());self::assertSame('https://bro-world.local/notifications/users/user-123',$n->topic());}
 public function testInvalidEmail():void{$this->expectException(\InvalidArgumentException::class);new EmailNotification('bad','Welcome','Hello');}
 public function testHeaderInjection():void{$this->expectException(\InvalidArgumentException::class);new EmailNotification('a@example.test',"Hi\r\nBcc: other@example.test",'Hello');}
 public function testInvalidTopic():void{$this->expectException(\InvalidArgumentException::class);new PushNotification('*','Hello','Hello');}
 public function testEmptyBody():void{$this->expectException(\InvalidArgumentException::class);new PushNotification('user','Hello','');}
 public function testUnknownChannel():void{$this->expectException(\InvalidArgumentException::class);NotificationFactory::create(['channel'=>'sms','recipient'=>'user','subject'=>'Hello','body'=>'Hello']);}
 public function testMissingFields():void{$this->expectException(\InvalidArgumentException::class);NotificationFactory::create(['channel'=>'push']);}
}
