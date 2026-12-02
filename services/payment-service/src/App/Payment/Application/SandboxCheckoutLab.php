<?php
declare(strict_types=1);

namespace App\Payment\Application;

use App\Payment\Provider\SandboxHttp;
use App\Payment\Provider\StripeSandbox;
use App\Payment\Provider\PayPalSandbox;
use Ramsey\Uuid\Uuid;

/** Isolated development lab. Never mutates shop_payments or order state. */
final readonly class SandboxCheckoutLab
{
    private const SHOP = 'http://localhost:5173/payment-sandbox';
    private const PAYPAL = 'https://api-m.sandbox.paypal.com';
    private const CENTS = 1000;

    public function __construct(private SandboxHttp $http, private SandboxAttemptStore $attempts, private StripeSandbox $stripe, private PayPalSandbox $paypal) {}

    public function config(): array
    {
        $enabled = getenv('PAYMENT_SANDBOX_CHECKOUT') === '1';
        return ['enabled'=>$enabled, 'fake'=>$enabled, 'stripe'=>$enabled && str_starts_with(getenv('STRIPE_TEST_SECRET') ?: '', 'sk_test_'),
            'paypal'=>$enabled && (bool)getenv('PAYPAL_SANDBOX_CLIENT_ID') && (bool)getenv('PAYPAL_SANDBOX_CLIENT_SECRET'),
            'cents'=>self::CENTS, 'currency'=>'EUR'];
    }

    private function key(): string
    {
        $key = getenv('APP_SECRET') ?: '';
        if (strlen($key) < 16) throw new \RuntimeException('Sandbox signing secret unavailable');
        return $key;
    }

    public function binding(string $owner, string $attempt): string
    {
        return hash_hmac('sha256', $owner.':'.$attempt, $this->key());
    }

    private function paypalToken(): string
    {
        $result = $this->http->request(self::PAYPAL.'/v1/oauth2/token',
            ['Content-Type: application/x-www-form-urlencoded'],
            getenv('PAYPAL_SANDBOX_CLIENT_ID').':'.getenv('PAYPAL_SANDBOX_CLIENT_SECRET'), 'grant_type=client_credentials');
        return $result['access_token'];
    }

    public function start(string $owner, string $provider, string $attempt, string $scenario): array
    {
        if (!Uuid::isValid($attempt) || !in_array($provider,['fake','stripe','paypal'],true)
            || !in_array($scenario,$provider==='fake'?['approve','decline']:['approve','manual'],true)) throw new \InvalidArgumentException('Invalid sandbox request');
        if (!$this->config()[$provider]) throw new \DomainException('Sandbox provider disabled');
        return $this->attempts->locked($attempt,function()use($owner,$provider,$attempt,$scenario){
            $old=$this->attempts->begin($owner,$provider,$attempt,$scenario);
            if ($old['status']!=='created') return $this->attempts->response($old);
            $result=$this->startProvider($owner,$provider,$attempt,$scenario);
            return $this->attempts->recordStart($attempt,$result);
        });
    }

    private function startProvider(string $owner, string $provider, string $attempt, string $scenario): array
    {
        if (!Uuid::isValid($attempt) || !in_array($provider,['fake','stripe','paypal'],true)) throw new \InvalidArgumentException('Invalid sandbox request');
        if (!$this->config()[$provider]) throw new \DomainException('Sandbox provider disabled');
        $binding=$this->binding($owner,$attempt);
        if ($provider==='fake') {
            if (!in_array($scenario,['approve','decline'],true)) throw new \InvalidArgumentException('Invalid sandbox scenario');
            return ['provider'=>'fake','status'=>$scenario==='approve'?'succeeded':'declined','cents'=>self::CENTS,'currency'=>'EUR'];
        }
        if ($provider==='stripe') {
            $payload=['mode'=>'payment','success_url'=>self::SHOP.'?provider=stripe&attempt='.$attempt.'&reference={CHECKOUT_SESSION_ID}',
                'cancel_url'=>self::SHOP.'?cancelled=1','client_reference_id'=>$binding,
                'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>'eur','unit_amount'=>self::CENTS,'product_data'=>['name'=>'Bro World sandbox test']]]],
                'payment_method_types'=>['card']];
            if ($scenario==='manual') $payload['payment_intent_data']=['capture_method'=>'manual','metadata'=>['sandbox_binding'=>$binding]];
            $p=$this->http->request('https://api.stripe.com/v1/checkout/sessions',
                ['Authorization: Bearer '.getenv('STRIPE_TEST_SECRET'),'Idempotency-Key: lab-'.$binding,'Content-Type: application/x-www-form-urlencoded'],null,http_build_query($payload));
            if (($p['livemode']??true)!==false || !str_starts_with($p['url']??'','https://checkout.stripe.com/')) throw new \RuntimeException('Unexpected Stripe sandbox response');
            return ['provider'=>'stripe','url'=>$p['url'],'reference'=>$p['id']];
        }
        $p=$this->http->request(self::PAYPAL.'/v2/checkout/orders',
            ['Authorization: Bearer '.$this->paypalToken(),'Content-Type: application/json','PayPal-Request-Id: '.substr($binding,0,36)],null,
            json_encode(['intent'=>$scenario==='manual'?'AUTHORIZE':'CAPTURE','purchase_units'=>[['custom_id'=>$binding,'amount'=>['currency_code'=>'EUR','value'=>'10.00']]],
                'payment_source'=>['paypal'=>['experience_context'=>['return_url'=>self::SHOP.'?provider=paypal&attempt='.$attempt,'cancel_url'=>self::SHOP.'?cancelled=1','user_action'=>'PAY_NOW']]]],JSON_THROW_ON_ERROR));
        foreach($p['links']??[] as $link) {
            if (in_array($link['rel']??null,['approve','payer-action'],true) && str_starts_with($link['href']??'','https://www.sandbox.paypal.com/')) return ['provider'=>'paypal','url'=>$link['href'],'reference'=>$p['id']];
        }
        throw new \RuntimeException('PayPal approval URL unavailable');
    }

    public function status(string $owner,string $provider,string $attempt,string $reference): array
    {
        if (!Uuid::isValid($attempt) || !in_array($provider,['stripe','paypal'],true)) throw new \InvalidArgumentException('Invalid sandbox request');
        if (!$this->config()[$provider]) throw new \DomainException('Sandbox provider disabled');
        return $this->attempts->locked($attempt,function()use($owner,$provider,$attempt,$reference){
            $old=$this->attempts->owned($owner,$attempt);
            if ($old['provider']!==$provider || !hash_equals((string)$old['provider_reference'],$reference)) throw new \DomainException('Sandbox transaction mismatch');
            if (in_array($old['status'],['succeeded','declined','expired','cancelled'],true)) return $this->attempts->response($old);
            $result=$this->providerStatus($owner,$provider,$attempt,$reference,$old['scenario']);
            return $this->attempts->recordStatus($attempt,$result['status']);
        });
    }

    public function refreshOwned(string $owner,string $attempt): array
    {
        if (!$this->config()['enabled']||!Uuid::isValid($attempt)) throw new \InvalidArgumentException('Invalid attempt');
        $row=$this->attempts->owned($owner,$attempt);
        if (!in_array($row['provider'],['stripe','paypal'],true)||!$row['provider_reference']) return $this->attempts->response($row,false);
        return $this->status($owner,$row['provider'],$attempt,$row['provider_reference']);
    }

    public function history(string $owner): array
    {
        if (!$this->config()['enabled']) throw new \DomainException('Sandbox disabled');
        return ['items'=>$this->attempts->history($owner)];
    }

    private function providerStatus(string $owner,string $provider,string $attempt,string $reference,string $scenario): array
    {
        if (!Uuid::isValid($attempt) || !in_array($provider,['stripe','paypal'],true)) throw new \InvalidArgumentException('Invalid sandbox request');
        if (!$this->config()[$provider]) throw new \DomainException('Sandbox provider disabled');
        $binding=$this->binding($owner,$attempt);
        if ($provider==='stripe') {
            if (!preg_match('/^cs_test_[a-zA-Z0-9_]+$/D',$reference)) throw new \InvalidArgumentException('Invalid sandbox reference');
            $p=$this->http->request('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($reference),['Authorization: Bearer '.getenv('STRIPE_TEST_SECRET')]);
            if (($p['livemode']??true)!==false || !hash_equals($binding,(string)($p['client_reference_id']??'')) || ($p['amount_total']??null)!==self::CENTS || ($p['currency']??null)!=='eur') throw new \DomainException('Sandbox transaction mismatch');
            if ($scenario==='manual' && !empty($p['payment_intent'])) {
                $intent=$this->stripe->manualIntent($p['payment_intent'],$binding,self::CENTS,'EUR');
                return ['status'=>self::manualStatus($intent['status'])];
            }
            return ['provider'=>'stripe','status'=>($p['payment_status']??null)==='paid'?'succeeded':(($p['status']??null)==='expired'?'expired':'pending'),'cents'=>self::CENTS,'currency'=>'EUR'];
        }
        if ($scenario==='manual') return $this->paypal->manualStatus($reference,$binding);
        if (!preg_match('/^[a-zA-Z0-9]{8,64}$/D',$reference)) throw new \InvalidArgumentException('Invalid sandbox reference');
        $headers=['Authorization: Bearer '.$this->paypalToken(),'Content-Type: application/json'];
        $url=self::PAYPAL.'/v2/checkout/orders/'.rawurlencode($reference);
        $p=$this->http->request($url,$headers);
        $unit=$p['purchase_units'][0]??[];
        if (count($p['purchase_units']??[])!==1 || !hash_equals($binding,(string)($unit['custom_id']??'')) || ($unit['amount']['currency_code']??null)!=='EUR' || ($unit['amount']['value']??null)!=='10.00') throw new \DomainException('Sandbox transaction mismatch');
        if (($p['status']??null)==='APPROVED') $p=$this->http->request($url.'/capture',[...$headers,'PayPal-Request-Id: '.substr(hash('sha256','capture:'.$binding),0,36)],null,'{}');
        $capture=$p['purchase_units'][0]['payments']['captures'][0]??[];
        $paid=($p['status']??null)==='COMPLETED' && ($capture['status']??null)==='COMPLETED' && ($capture['amount']['currency_code']??null)==='EUR' && ($capture['amount']['value']??null)==='10.00';
        return ['provider'=>'paypal','status'=>$paid?'succeeded':'pending','cents'=>self::CENTS,'currency'=>'EUR'];
    }

    public static function manualStatus(string $status): string
    {
        return match($status) {
            'requires_capture'=>'authorized',
            'succeeded'=>'succeeded',
            'canceled'=>'cancelled',
            default=>'pending',
        };
    }

    public function manualOperation(string $owner,string $attempt,string $action): array
    {
        if (!Uuid::isValid($attempt)||!in_array($action,['capture','cancel'],true)) throw new \InvalidArgumentException('Invalid operation');
        return $this->attempts->locked($attempt,function()use($owner,$attempt,$action){
            $old=$this->attempts->owned($owner,$attempt);
            if (!in_array($old['provider'],['stripe','paypal'],true)||$old['scenario']!=='manual'||!$this->config()[$old['provider']]) throw new \DomainException('Manual provider unavailable');
            $terminal=$action==='capture'?'succeeded':'cancelled';
            if ($old['status']===$terminal) return $this->attempts->response($old,false);
            if ($old['status']!=='authorized') throw new \DomainException('Authorization required');
            $binding=$this->binding($owner,$attempt);
            $reference=$old['provider_reference'];
            if ($old['provider']==='paypal') {
                $result=$this->paypal->manualOperation($reference,$binding,$action);
                return $this->attempts->recordStatus($attempt,$result['status']);
            }
            if (!preg_match('/^cs_test_[a-zA-Z0-9_]+$/D',$reference)) throw new \DomainException('Invalid session');
            $session=$this->http->request('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($reference),['Authorization: Bearer '.getenv('STRIPE_TEST_SECRET')]);
            if (($session['livemode']??true)!==false||!hash_equals($binding,(string)($session['client_reference_id']??''))||!is_string($session['payment_intent']??null)) throw new \DomainException('Session mismatch');
            $intent=$this->stripe->operate($session['payment_intent'],$binding,self::CENTS,'EUR',$action);
            return $this->attempts->recordStatus($attempt,self::manualStatus($intent['status']));
        });
    }
}
