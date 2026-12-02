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

    /** Fetch the intent behind an owned Checkout Session, then validate its binding. */
    public function manualIntent(string $reference,string $binding,int $cents,string $currency): array
    {
        if (!preg_match('/^pi_[A-Za-z0-9]+$/D',$reference)) throw new \InvalidArgumentException('Invalid intent reference');
        $intent=$this->http->request('https://api.stripe.com/v1/payment_intents/'.rawurlencode($reference),$this->headers());
        self::assertManualIntent($intent,$binding,$cents,$currency);
        return $intent;
    }

    public function operate(string $reference,string $binding,int $cents,string $currency,string $action): array
    {
        if (!in_array($action,['capture','cancel'],true)) throw new \InvalidArgumentException('Invalid Stripe operation');
        $intent=$this->manualIntent($reference,$binding,$cents,$currency);
        $terminal=$action==='capture'?'succeeded':'canceled';
        if ($intent['status']===$terminal) return $intent;
        if ($intent['status']!=='requires_capture') throw new \DomainException('Intent is not authorized');
        $payload=$action==='capture'?['amount_to_capture'=>$cents]:['cancellation_reason'=>'requested_by_customer'];
        $result=$this->http->request('https://api.stripe.com/v1/payment_intents/'.rawurlencode($reference).'/'.$action,
            [...$this->headers(),'Idempotency-Key: manual-'.$action.'-'.$binding,'Content-Type: application/x-www-form-urlencoded'],null,http_build_query($payload));
        self::assertManualIntent($result,$binding,$cents,$currency);
        if (($result['status']??null)!==$terminal) throw new \RuntimeException('Unexpected Stripe operation status');
        return $result;
    }

    public static function assertManualIntent(array $intent,string $binding,int $cents,string $currency): void
    {
        if (($intent['livemode']??true)!==false || ($intent['capture_method']??null)!=='manual'
            || ($intent['amount']??null)!==$cents || ($intent['currency']??null)!==strtolower($currency)
            || !hash_equals($binding,(string)($intent['metadata']['sandbox_binding']??'')))
            throw new \DomainException('Stripe intent mismatch');
        if (($intent['status']??null)==='requires_capture' && ($intent['amount_capturable']??null)!==$cents)
            throw new \DomainException('Incomplete Stripe authorization');
        if (($intent['status']??null)==='succeeded' && ($intent['amount_received']??null)!==$cents)
            throw new \DomainException('Incomplete Stripe capture');
    }

    private function headers(): array
    {
        $key=getenv('STRIPE_TEST_SECRET')?:'';
        if (!str_starts_with($key,'sk_test_')) throw new \DomainException('Stripe test credentials required');
        return ['Authorization: Bearer '.$key];
    }
}
