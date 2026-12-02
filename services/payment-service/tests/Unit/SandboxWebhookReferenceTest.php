<?php
declare(strict_types=1);
namespace Tests\Unit;
use App\Payment\Application\SandboxWebhookReference;
use PHPUnit\Framework\TestCase;
final class SandboxWebhookReferenceTest extends TestCase
{
    public function testStripeOnlyAcceptsTestSessions():void
    {
        self::assertSame('cs_test_abc',SandboxWebhookReference::extract('stripe','checkout.session.completed',['data'=>['object'=>['id'=>'cs_test_abc']]]));
        self::assertNull(SandboxWebhookReference::extract('stripe','checkout.session.completed',['data'=>['object'=>['id'=>'cs_live_abc']]]));
    }
    public function testPayPalOrderReference():void
    {
        self::assertSame('ABCDEFGH123',SandboxWebhookReference::extract('paypal','PAYMENT.CAPTURE.COMPLETED',['resource'=>['supplementary_data'=>['related_ids'=>['order_id'=>'ABCDEFGH123']]]]));
    }
    public function testUnmappedEventDoesNotQueueJob():void {self::assertNull(SandboxWebhookReference::extract('stripe','payment_intent.succeeded',['data'=>['object'=>['id'=>'pi_abc']]]));}
}
