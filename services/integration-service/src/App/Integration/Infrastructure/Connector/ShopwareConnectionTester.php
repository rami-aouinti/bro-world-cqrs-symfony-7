<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
use App\Integration\Domain\Connector\ConnectionTester;
use App\Integration\Infrastructure\Security\EndpointPolicy;

final readonly class ShopwareConnectionTester implements ConnectionTester
{
    public function __construct(private EndpointPolicy $policy) {}
    public function type(): string { return 'shopware'; }
    public function test(string $endpoint,array $credentials): bool
    {
        $endpoint = $this->policy->normalize($endpoint);
        $pin = $this->policy->resolve($endpoint);
        $curl = curl_init($endpoint.'/api/oauth/token');
        $body = '';
        curl_setopt_array($curl,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>json_encode(['grant_type'=>'client_credentials','client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret']],JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_PROTOCOLS=>$this->policy->protocol($endpoint),CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body): int {
                if (strlen($body)+strlen($chunk)>65536) return 0;
                $body.=$chunk;
                return strlen($chunk);
            },
        ]);
        try {
            $ok = curl_exec($curl);
            $status = curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            $data = json_decode($body,true);
            return $ok!==false && $status===200 && is_string($data['access_token']??null) && $data['access_token']!=='';
        } finally { curl_close($curl); }
    }
}
