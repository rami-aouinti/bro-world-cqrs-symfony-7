<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Commerce\CheckoutRiskGateway;
use PHPUnit\Framework\TestCase;
final class CheckoutRiskGatewayTest extends TestCase
{
    public function testDecision(): void
    {
        foreach (['approved','rejected','manual_review'] as $decision) self::assertSame($decision,CheckoutRiskGateway::decision('order',['order_id'=>'order','decision'=>$decision]));
    }
    public function testUnknownDecisionFailsClosed(): void
    {
        $this->expectException(\RuntimeException::class);
        CheckoutRiskGateway::decision('order',['order_id'=>'order','decision'=>'unknown']);
    }
}
