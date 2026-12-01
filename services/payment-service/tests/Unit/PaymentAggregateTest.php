<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Domain\PaymentAggregate;
use PHPUnit\Framework\TestCase;

final class PaymentAggregateTest extends TestCase
{
    public function testLifecycleAndReplay(): void
    {
        $p = new PaymentAggregate(1000);
        $p->decide(true);
        $p->capture();
        $p->refund(300);
        self::assertSame('partially_refunded',$p->status());
        $p->refund(700);
        $replay = PaymentAggregate::reconstitute(1000,$p->events());
        self::assertSame('refunded',$replay->status());
        self::assertSame(1000,$replay->refunded());
        self::assertSame(4,$replay->version());
        self::assertSame([],$replay->events());
    }
    public function testDeclinedCannotCapture(): void
    {
        $p = new PaymentAggregate(1000); $p->decide(false);
        $this->expectException(\DomainException::class); $p->capture();
    }
    public function testOverRefundRejected(): void
    {
        $p = new PaymentAggregate(1000); $p->decide(true); $p->capture(); $p->refund(400);
        $this->expectException(\DomainException::class); $p->refund(601);
    }
    public function testCancelledCannotCapture(): void
    {
        $p = new PaymentAggregate(1000); $p->decide(true); $p->cancel();
        $this->expectException(\DomainException::class); $p->capture();
    }
    public function testDuplicateCaptureRejected(): void
    {
        $p = new PaymentAggregate(1000); $p->decide(true); $p->capture();
        $this->expectException(\DomainException::class); $p->capture();
    }
}
