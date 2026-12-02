<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\OrderPaymentGateway;
use PHPUnit\Framework\TestCase;
final class OrderPaymentGatewayTest extends TestCase
{
    private const ID='15eab25a-6178-434f-8c15-94bca7361bf3';
    public function testAuthorization():void
    {
        self::assertSame('authorized',OrderPaymentGateway::authorizationStatus(self::ID,['order_id'=>self::ID,'status'=>'authorized']));
        self::assertSame('declined',OrderPaymentGateway::authorizationStatus(self::ID,['order_id'=>self::ID,'status'=>'declined']));
    }
    public function testRejectsUnboundAuthorization():void
    {
        $this->expectException(\RuntimeException::class);
        OrderPaymentGateway::authorizationStatus(self::ID,['order_id'=>'another','status'=>'authorized']);
    }
    public function testCapture():void
    {
        OrderPaymentGateway::assertCapture(self::ID,1000,['order_id'=>self::ID,'status'=>'captured','captured_cents'=>1000]);
        $this->addToAssertionCount(1);
    }
    public function testRejectsWrongAmount():void
    {
        $this->expectException(\RuntimeException::class);
        OrderPaymentGateway::assertCapture(self::ID,1000,['order_id'=>self::ID,'status'=>'captured','captured_cents'=>999]);
    }
}
