<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\{StripeSandboxConfig, StripeReconciliationTarget, StripeTestSubscriptionPolicy};
use PHPUnit\Framework\TestCase;

final class SaasStripeTestSubscriptionPolicyTest extends TestCase
{
    private function fixture(): array
    {
        return ['id'=>'sub_test','customer'=>'cus_test','livemode'=>false,'object'=>'subscription',
            'items'=>['has_more'=>false,'data'=>[['quantity'=>1,'price'=>['id'=>'price_starter','livemode'=>false,'active'=>true,'currency'=>'eur','unit_amount'=>4900,'type'=>'recurring','billing_scheme'=>'per_unit','recurring'=>['interval'=>'month','interval_count'=>1,'usage_type'=>'licensed']]]]],
            'status'=>'active','current_period_end'=>1800000000,'cancel_at_period_end'=>false];
    }

    private function normalize(array $row): array
    {
        $config = new StripeSandboxConfig('sk_test_example',['starter'=>'price_starter','professional'=>'price_pro','enterprise'=>'price_enterprise'],'https://connect.example.test');
        $target = StripeReconciliationTarget::fromVerifiedEvent(['type'=>'customer.subscription.updated','data'=>['object'=>['id'=>'sub_test','customer'=>'cus_test']]]);
        self::assertNotNull($target);
        return (new StripeTestSubscriptionPolicy($config))->normalize($row,$target,new \DateTimeImmutable('@1796600000'));
    }

    public function testActiveSubscription(): void
    {
        $row = $this->normalize($this->fixture());
        self::assertSame('starter',$row['plan']);
        self::assertSame('active',$row['status']);
        self::assertNotNull($row['access_until']);
    }

    public function testPastDueHasNoAccessDeadline(): void
    {
        $row = $this->normalize(array_replace($this->fixture(),['status'=>'past_due']));
        self::assertSame('past_due',$row['status']);
        self::assertNull($row['access_until']);
    }

    public function testWrongCustomerIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        $this->normalize(array_replace($this->fixture(),['customer'=>'cus_other']));
    }

    public function testLiveModeIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        $this->normalize(array_replace($this->fixture(),['livemode'=>true]));
    }

    public function testTrialEndsBeforeBillingPeriod(): void
    {
        $row = $this->normalize(array_replace($this->fixture(),['status'=>'trialing','trial_end'=>1796700000]));
        self::assertSame(gmdate('Y-m-d H:i:s',1796700000),$row['access_until']);
    }
}
