<?php
declare(strict_types=1);
namespace Tests;
use App\Fraud\Domain\CheckoutRiskPolicy;
use PHPUnit\Framework\TestCase;
final class CheckoutRiskPolicyTest extends TestCase
{
    public function testDemoPolicy(): void
    {
        self::assertSame(10,CheckoutRiskPolicy::assess(99999,'EUR')['score']);
        self::assertSame(70,CheckoutRiskPolicy::assess(100000,'EUR')['score']);
        self::assertSame(70,CheckoutRiskPolicy::assess(100,'USD')['score']);
    }
    public function testInvalidAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CheckoutRiskPolicy::assess(-1,'EUR');
    }
}
