<?php
declare(strict_types=1);
namespace App\Payment\Provider;
final readonly class StripeSandbox implements PaymentProvider
{
    public function __construct(private SandboxHttp $http) {}
    public function inspect(string $reference): array
    {
        $key=getenv('STRIPE_TEST_SECRET') ?: '';
        if (!str_starts_with($key,'sk_test_') || !preg_match('/^pi_[A-Za-z0-9]+$/D',$reference)) throw new \InvalidArgumentException('Stripe test credentials or reference invalid');
        $p=$this->http->request('https://api.stripe.com/v1/payment_intents/'.rawurlencode($reference),['Authorization: Bearer '.$key]);
        if (($p['livemode']??true)!==false) throw new \RuntimeException('Live resources forbidden');
        return ['provider'=>'stripe','reference'=>$p['id'],'status'=>$p['status'],'amount'=>$p['amount'],'currency'=>strtoupper($p['currency'])];
    }
}
