<?php
declare(strict_types=1);
namespace App\Commerce;

final readonly class CheckoutRiskGateway
{
    public function __construct(private Http $http) {}
    public function enabled(): bool { return getenv('ORDER_FRAUD_GATE_ENABLED')==='1'; }
    public function assess(string $id,int $cents,string $currency,string $token): string
    {
        $secret=getenv('COMMERCE_INTERNAL_SECRET');
        if (!$secret) throw new \RuntimeException('Internal secret missing');
        $result=$this->http->call('http://fraud-service:8080/api/fraud/internal/checkout/'.$id,'PUT',['cents'=>$cents,'currency'=>$currency],$token,['X-Commerce-Secret: '.$secret]);
        return self::decision($id,$result);
    }
    public static function decision(string $id,array $result): string
    {
        if (($result['order_id']??null)!==strtolower($id)||!in_array($result['decision']??null,['approved','rejected','manual_review'],true)) throw new \RuntimeException('Unexpected fraud decision');
        return $result['decision'];
    }
}
