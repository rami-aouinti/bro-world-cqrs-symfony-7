<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Application\SandboxRefunds;
use App\Payment\Provider\SandboxRefundProvider;
use PHPUnit\Framework\TestCase;
final class SandboxRefundTest extends TestCase
{
    public function testDecimalConversion():void {self::assertSame('0.01',SandboxRefundProvider::decimal(1));self::assertSame('10.00',SandboxRefundProvider::decimal(1000));}
    public function testRemainingBalance():void {SandboxRefunds::assertBalance(300,1000,700);$this->addToAssertionCount(1);}
    public function testRejectOverRefund():void {$this->expectException(\DomainException::class);SandboxRefunds::assertBalance(301,1000,700);}
    public function testRejectZero():void {$this->expectException(\DomainException::class);SandboxRefunds::assertBalance(0,1000,0);}
}
