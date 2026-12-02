<?php
declare(strict_types=1);
namespace App\Payment\Provider;
final readonly class PayPalSandbox implements PaymentProvider
{
    private const BASE='https://api-m.sandbox.paypal.com';
    public function __construct(private SandboxHttp $http) {}
    private function token(): string
    {
        $id=getenv('PAYPAL_SANDBOX_CLIENT_ID');$secret=getenv('PAYPAL_SANDBOX_CLIENT_SECRET');
        if (!$id||!$secret) throw new \RuntimeException('PayPal sandbox credentials missing');
        $p=$this->http->request(self::BASE.'/v1/oauth2/token',['Content-Type: application/x-www-form-urlencoded'],$id.':'.$secret,'grant_type=client_credentials');
        return $p['access_token'];
    }
    public function inspect(string $reference): array
    {
        if (!preg_match('/^[A-Za-z0-9]{8,64}$/D',$reference)) throw new \InvalidArgumentException('Invalid PayPal reference');
        $p=$this->http->request(self::BASE.'/v2/checkout/orders/'.rawurlencode($reference),['Authorization: Bearer '.$this->token()]);
        return ['provider'=>'paypal','reference'=>$p['id'],'status'=>$p['status']];
    }
    public function verify(array $headers,array $event): bool
    {
        $id=getenv('PAYPAL_SANDBOX_WEBHOOK_ID');
        if (!$id) throw new \RuntimeException('PayPal webhook not configured');
        $data=['webhook_id'=>$id,'webhook_event'=>$event];
        foreach (['auth_algo'=>'paypal-auth-algo','cert_url'=>'paypal-cert-url','transmission_id'=>'paypal-transmission-id','transmission_sig'=>'paypal-transmission-sig','transmission_time'=>'paypal-transmission-time'] as $key=>$name) {
            if (empty($headers[$name])) return false;
            $data[$key]=$headers[$name];
        }
        $result=$this->http->request(self::BASE.'/v1/notifications/verify-webhook-signature',['Authorization: Bearer '.$this->token(),'Content-Type: application/json'],null,json_encode($data,JSON_THROW_ON_ERROR));
        return ($result['verification_status']??null)==='SUCCESS';
    }

    private function headers(): array
    {
        return ['Authorization: Bearer '.$this->token(),'Content-Type: application/json'];
    }

    private function reference(string $id): string
    {
        if (!preg_match('/^[A-Za-z0-9]{8,64}$/D',$id)) throw new \InvalidArgumentException('Invalid PayPal reference');
        return rawurlencode($id);
    }

    public static function assertOrder(array $order,string $binding): array
    {
        $unit=$order['purchase_units'][0]??[];
        if (count($order['purchase_units']??[])!==1 || ($order['intent']??null)!=='AUTHORIZE'
            || !hash_equals($binding,(string)($unit['custom_id']??''))
            || ($unit['amount']['currency_code']??null)!=='EUR'||($unit['amount']['value']??null)!=='10.00')
            throw new \DomainException('PayPal order mismatch');
        return $unit;
    }

    public function manualStatus(string $reference,string $binding,bool $authorize=true): array
    {
        $url=self::BASE.'/v2/checkout/orders/'.$this->reference($reference);
        $headers=$this->headers();
        $order=$this->http->request($url,$headers);
        $unit=self::assertOrder($order,$binding);
        if (($order['status']??null)==='APPROVED' && $authorize) {
            $this->http->request($url.'/authorize',[...$headers,'PayPal-Request-Id: '.substr(hash('sha256','authorize:'.$binding),0,36)],null,'{}');
            $order=$this->http->request($url,$headers);
            $unit=self::assertOrder($order,$binding);
        }
        $authorization=$unit['payments']['authorizations'][0]??null;
        if (!$authorization) return ['status'=>'pending'];
        $id=$authorization['id']??'';
        $a=$this->http->request(self::BASE.'/v2/payments/authorizations/'.$this->reference($id),$headers);
        self::assertAmount($a);
        $status=match($a['status']??null) {
            'CREATED'=>'authorized',
            'VOIDED'=>'cancelled',
            'EXPIRED'=>'expired',
            'DENIED'=>'declined',
            'CAPTURED'=>'succeeded',
            default=>'pending',
        };
        if ($status==='succeeded') {
            $captures=$unit['payments']['captures']??[];
            if (count($captures)!==1 || ($captures[0]['status']??null)!=='COMPLETED') return ['status'=>'pending'];
            self::assertAmount($captures[0]);
        }
        return ['status'=>$status,'authorization'=>$id];
    }

    public function manualOperation(string $reference,string $binding,string $action): array
    {
        if (!in_array($action,['capture','cancel'],true)) throw new \InvalidArgumentException('Invalid operation');
        $state=$this->manualStatus($reference,$binding,false);
        $terminal=$action==='capture'?'succeeded':'cancelled';
        if ($state['status']===$terminal) return $state;
        if ($state['status']!=='authorized') throw new \DomainException('PayPal authorization required');
        $url=self::BASE.'/v2/payments/authorizations/'.$this->reference($state['authorization']).'/'.($action==='capture'?'capture':'void');
        $headers=[...$this->headers(),'PayPal-Request-Id: '.substr(hash('sha256',$action.':'.$binding),0,36)];
        $body=$action==='capture'?json_encode(['amount'=>['currency_code'=>'EUR','value'=>'10.00'],'final_capture'=>true],JSON_THROW_ON_ERROR):'{}';
        $this->http->request($url,$headers,null,$body);
        $state=$this->manualStatus($reference,$binding,false);
        if ($state['status']!==$terminal) throw new \RuntimeException('PayPal operation not yet confirmed');
        return $state;
    }

    public static function assertAmount(array $resource): void
    {
        if (($resource['amount']['currency_code']??null)!=='EUR'||($resource['amount']['value']??null)!=='10.00')
            throw new \DomainException('PayPal amount mismatch');
    }
}
