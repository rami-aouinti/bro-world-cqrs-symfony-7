<?php
declare(strict_types=1);

namespace App\Integration\Infrastructure\Connector;

use App\Integration\Application\Saas\ShopwarePermissionProbe;
use App\Integration\Infrastructure\Security\EndpointPolicy;

final readonly class ShopwareReadPermissionProbe implements ShopwarePermissionProbe
{
    public function __construct(private EndpointPolicy $policy) {}

    public function probe(string $endpoint,#[\SensitiveParameter] array $credentials): string
    {
        $origin=$this->policy->normalize($endpoint);
        if (!str_starts_with($origin,'https://')||$this->policy->isSandbox($origin)) {
            throw new \InvalidArgumentException('Approved HTTPS origin required.');
        }
        $pin=$this->policy->resolve($origin);
        [$status,$body]=$this->request($origin,$pin,'/api/oauth/token',['grant_type'=>'client_credentials','client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret']]);
        if (in_array($status,[400,401,403],true)) {
            return 'authentication_failed';
        }
        if ($status!==200) {
            return 'unavailable';
        }
        $token=$body['access_token']??null;
        if (!is_string($token)||strlen($token)>16384||!preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D',$token)) {
            return 'unavailable';
        }
        unset($body);
        // Read at most one product ID. No product fields or data are returned to the caller.
        [$status,$body]=$this->request($origin,$pin,'/api/search/product',['limit'=>1,'page'=>1,'total-count-mode'=>0,'includes'=>['product'=>['id']]],$token);
        unset($token);
        return self::classifyProductResponse($status,$body);
    }

    public static function classifyProductResponse(int $status,array $body): string
    {
        if (in_array($status,[401,403],true)) {
            return 'product_access_denied';
        }
        if ($status!==200||!is_array($body['data']??null)||!array_is_list($body['data'])||count($body['data'])>1) {
            return 'unavailable';
        }
        foreach ($body['data'] as $item) {
            if (!is_array($item)||!is_string($item['id']??null)||!preg_match('/^[a-f0-9]{32}$/iD',$item['id'])) {
                return 'unavailable';
            }
        }
        return 'product_read_allowed';
    }

    private function request(string $origin,string $pin,string $path,#[\SensitiveParameter] array $data,#[\SensitiveParameter] ?string $token=null): array
    {
        $curl=curl_init($origin.$path);
        if ($curl===false) {
            throw new \RuntimeException('Diagnostic transport unavailable.');
        }
        $body='';
        $headers=['Content-Type: application/json','Accept: application/json'];
        if ($token!==null) {
            $headers[]='Authorization: Bearer '.$token;
        }
        try {
            if (!curl_setopt_array($curl,[
                CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR),
                CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,
                CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body): int {
                    if (strlen($body)+strlen($chunk)>65536) return 0;
                    $body.=$chunk;
                    return strlen($chunk);
                },
            ])||curl_exec($curl)===false) {
                return [0,[]];
            }
            $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            $json=json_decode($body,true);
            return [$status,is_array($json)?$json:[]];
        } finally {
            curl_close($curl);
        }
    }
}
