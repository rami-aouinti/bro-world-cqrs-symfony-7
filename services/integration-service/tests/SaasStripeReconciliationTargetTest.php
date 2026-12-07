<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\StripeReconciliationTarget;
use PHPUnit\Framework\TestCase;

final class SaasStripeReconciliationTargetTest extends TestCase
{
    public function testSubscriptionUpdateUsesSubscriptionObjectId(): void
    {
        $target = StripeReconciliationTarget::fromVerifiedEvent(['type'=>'customer.subscription.updated','data'=>['object'=>['id'=>'sub_test','customer'=>'cus_test','status'=>'active']]]);
        self::assertNotNull($target);
        self::assertSame('sub_test',$target->subscriptionId);
        self::assertSame('cus_test',$target->customerId);
    }

    public function testInvoiceUsesSubscriptionReference(): void
    {
        $target = StripeReconciliationTarget::fromVerifiedEvent(['type'=>'invoice.paid','data'=>['object'=>['id'=>'in_test','customer'=>'cus_test','subscription'=>'sub_test']]]);
        self::assertNotNull($target);
        self::assertSame('sub_test',$target->subscriptionId);
    }

    public function testUnrelatedEventIsIgnored(): void
    {
        self::assertNull(StripeReconciliationTarget::fromVerifiedEvent(['type'=>'customer.created','data'=>['object'=>['id'=>'cus_test']]]));
    }

    public function testMalformedCustomerIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        StripeReconciliationTarget::fromVerifiedEvent(['type'=>'invoice.paid','data'=>['object'=>['customer'=>'invalid','subscription'=>'sub_test']]]);
    }
}
