<?php
declare(strict_types=1);
namespace App\Commerce;

use Ramsey\Uuid\Uuid;

/** Order-side adapter. The browser never supplies a provider decision or amount. */
final readonly class OrderPaymentGateway
{
    public function __construct(private Http $http) {}

    public function authorize(string $id,string $owner,int $cents,string $currency,string $scenario,string $token): string
    {
        $result=$this->http->call('http://payment-service:8080/api/payments/internal/'.$id,'PUT',
            ['cents'=>$cents,'currency'=>$currency,'owner_hash'=>$owner,'choice'=>$scenario,'provider'=>'fake'],
            $token,$this->headers());
        return self::authorizationStatus($id,$result);
    }

    public function capture(string $id,int $cents,string $token): void
    {
        $result=$this->http->call('http://payment-service:8080/api/payments/internal/'.$id.'/capture','POST',null,$token,
            [...$this->headers(),'Idempotency-Key: '.Uuid::uuid5(Uuid::NAMESPACE_URL,'order:'.$id.':capture')->toString()]);
        self::assertCapture($id,$cents,$result);
    }

    public static function authorizationStatus(string $id,array $result): string
    {
        if (($result['order_id']??null)!==strtolower($id)||!in_array($result['status']??null,['authorized','declined'],true))
            throw new \RuntimeException('Unexpected payment authorization response');
        return $result['status'];
    }

    public static function assertCapture(string $id,int $cents,array $result): void
    {
        if (($result['order_id']??null)!==strtolower($id)||($result['status']??null)!=='captured'
            ||!is_int($result['captured_cents']??null)||$result['captured_cents']!==$cents)
            throw new \RuntimeException('Unexpected capture result');
    }

    private function headers(): array
    {
        $secret=getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret) throw new \RuntimeException('Internal secret missing');
        return ['X-Commerce-Secret: '.$secret];
    }
}
