<?php
declare(strict_types=1);
namespace App\Tests\Unit;

use App\Commerce\OrderTenderAllocation;
use PHPUnit\Framework\TestCase;

final class OrderTenderAllocationTest extends TestCase
{
    public function testMixedPayment():void
    {
        $allocation=OrderTenderAllocation::allocate(24999,10000,'EUR','stripe');
        self::assertSame(14999,$allocation['external_cents']);
        OrderTenderAllocation::assertSettled($allocation,10000,14999,'EUR','stripe');
    }

    public function testGiftOnlyPayment():void
    {
        $allocation=OrderTenderAllocation::allocate(10000,10000,'EUR',null);
        self::assertSame(0,$allocation['external_cents']);
        OrderTenderAllocation::assertSettled($allocation,10000,0,'EUR',null);
    }

    public function testFakeProviderRejected():void
    {
        $this->expectException(\InvalidArgumentException::class);
        OrderTenderAllocation::allocate(20000,10000,'EUR','fake');
    }

    public function testUnderpaymentRejected():void
    {
        $allocation=OrderTenderAllocation::allocate(20000,10000,'EUR','paypal');
        $this->expectException(\DomainException::class);
        OrderTenderAllocation::assertSettled($allocation,10000,9999,'EUR','paypal');
    }

    public function testRefundAcrossBothTenders():void
    {
        $allocation=OrderTenderAllocation::allocate(20000,10000,'EUR','stripe');
        self::assertSame(['external_cents'=>4000,'gift_cents'=>3000,'currency'=>'EUR','provider'=>'stripe'],OrderTenderAllocation::refund($allocation,0,6000,7000));
    }

    public function testOverRefundRejected():void
    {
        $allocation=OrderTenderAllocation::allocate(20000,10000,'EUR','stripe');
        $this->expectException(\DomainException::class);
        OrderTenderAllocation::refund($allocation,5000,10000,5001);
    }

    public function testCurrencyMismatchRejected():void
    {
        $this->expectException(\InvalidArgumentException::class);
        OrderTenderAllocation::allocate(20000,10000,'USD','stripe');
    }

    public function testProviderMismatchRejected():void
    {
        $allocation=OrderTenderAllocation::allocate(20000,10000,'EUR','stripe');
        $this->expectException(\DomainException::class);
        OrderTenderAllocation::assertSettled($allocation,10000,10000,'EUR','paypal');
    }
}
