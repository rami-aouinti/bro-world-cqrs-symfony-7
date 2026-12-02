<?php
declare(strict_types=1);

namespace App\Payment\Provider;

/** Only verified sandbox captures may be refunded. */
final readonly class SandboxRefundProvider
{
    private const PAYPAL='https://api-m.sandbox.paypal.com';
    public function __construct(private SandboxHttp $http) {}

    public static function decimal(int $cents): string
    {
        if ($cents<1) throw new \InvalidArgumentException('Invalid refund amount');
        return sprintf('%d.%02d',intdiv($cents,100),$cents%100);
    }

    private function stripeHeaders(): array
    {
        $key=getenv('STRIPE_TEST_SECRET')?:'';
        if (!str_starts_with($key,'sk_test_')) throw new \DomainException('Stripe test credentials required');
        return ['Authorization: Bearer '.$key];
    }

    private function paypalHeaders(): array
    {
        $id=getenv('PAYPAL_SANDBOX_CLIENT_ID');$secret=getenv('PAYPAL_SANDBOX_CLIENT_SECRET');
        if (!$id||!$secret) throw new \DomainException('PayPal sandbox credentials required');
        $token=$this->http->request(self::PAYPAL.'/v1/oauth2/token',['Content-Type: application/x-www-form-urlencoded'],$id.':'.$secret,'grant_type=client_credentials');
        return ['Authorization: Bearer '.$token['access_token'],'Content-Type: application/json'];
    }

    public function execute(array $attempt,string $binding,string $operation,int $cents,?string $refundRef): array
    {
        $reference=$attempt['provider_reference'];
        $key=hash('sha256','refund:'.$binding.':'.$operation);
        if ($attempt['provider']==='stripe') {
            if (!preg_match('/^cs_test_[a-zA-Z0-9_]+$/D',$reference)) throw new \DomainException('Invalid Stripe session');
            $headers=$this->stripeHeaders();
            $s=$this->http->request('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($reference),$headers);
            $intent=$s['payment_intent']??'';
            if (($s['livemode']??true)!==false || !hash_equals($binding,(string)($s['client_reference_id']??'')) || ($s['amount_total']??null)!==1000 || ($s['currency']??null)!=='eur' || !is_string($intent)||!preg_match('/^pi_[A-Za-z0-9]+$/D',$intent)) throw new \DomainException('Stripe session mismatch');
            $p=$this->http->request('https://api.stripe.com/v1/payment_intents/'.rawurlencode($intent),$headers);
            if (($p['livemode']??true)!==false||($p['status']??null)!=='succeeded'||($p['amount_received']??null)!==1000||($p['currency']??null)!=='eur') throw new \DomainException('Stripe capture mismatch');
            if ($refundRef!==null) {
                if (!preg_match('/^re_[A-Za-z0-9]+$/D',$refundRef)) throw new \DomainException('Invalid refund reference');
                $r=$this->http->request('https://api.stripe.com/v1/refunds/'.rawurlencode($refundRef),$headers);
            } else {
                $r=$this->http->request('https://api.stripe.com/v1/refunds',[...$headers,'Idempotency-Key: '.$key,'Content-Type: application/x-www-form-urlencoded'],null,http_build_query(['payment_intent'=>$intent,'amount'=>$cents,'metadata'=>['sandbox_operation'=>$key]]));
            }
            if (($r['amount']??null)!==$cents||($r['currency']??null)!=='eur'||($r['payment_intent']??null)!==$intent||!hash_equals($key,(string)($r['metadata']['sandbox_operation']??''))) throw new \DomainException('Stripe refund mismatch');
            return ['reference'=>$r['id'],'status'=>match($r['status']??null){'succeeded'=>'succeeded','failed','canceled'=>'failed',default=>'pending'}];
        }
        if ($attempt['provider']!=='paypal'||!preg_match('/^[A-Za-z0-9]{8,64}$/D',$reference)) throw new \DomainException('Invalid PayPal order');
        $headers=$this->paypalHeaders();
        $order=$this->http->request(self::PAYPAL.'/v2/checkout/orders/'.rawurlencode($reference),$headers);
        $unit=$order['purchase_units'][0]??[];
        $captures=$unit['payments']['captures']??[];
        if (count($order['purchase_units']??[])!==1||!hash_equals($binding,(string)($unit['custom_id']??''))||($unit['amount']['currency_code']??null)!=='EUR'||($unit['amount']['value']??null)!=='10.00'||count($captures)!==1) throw new \DomainException('PayPal order mismatch');
        $capture=$captures[0];$captureId=$capture['id']??'';
        if (!preg_match('/^[A-Za-z0-9]{8,64}$/D',$captureId)||!in_array($capture['status']??null,['COMPLETED','PARTIALLY_REFUNDED','REFUNDED'],true)||($capture['amount']['currency_code']??null)!=='EUR'||($capture['amount']['value']??null)!=='10.00') throw new \DomainException('PayPal capture mismatch');
        if ($refundRef!==null) {
            if (!preg_match('/^[A-Za-z0-9]{8,64}$/D',$refundRef)) throw new \DomainException('Invalid refund reference');
            $r=$this->http->request(self::PAYPAL.'/v2/payments/refunds/'.rawurlencode($refundRef),$headers);
        } else {
            $r=$this->http->request(self::PAYPAL.'/v2/payments/captures/'.rawurlencode($captureId).'/refund',[...$headers,'PayPal-Request-Id: '.substr($key,0,36)],null,json_encode(['amount'=>['currency_code'=>'EUR','value'=>self::decimal($cents)]],JSON_THROW_ON_ERROR));
        }
        if (($r['amount']['currency_code']??null)!=='EUR'||($r['amount']['value']??null)!==self::decimal($cents)) throw new \DomainException('PayPal refund mismatch');
        return ['reference'=>$r['id'],'status'=>match($r['status']??null){'COMPLETED'=>'succeeded','FAILED','CANCELLED'=>'failed',default=>'pending'}];
    }
}
