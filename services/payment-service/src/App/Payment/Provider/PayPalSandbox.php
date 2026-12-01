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
}
