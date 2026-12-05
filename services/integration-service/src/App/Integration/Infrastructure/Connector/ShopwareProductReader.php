<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
use App\Integration\Domain\Connector\ProductReader;
use App\Integration\Infrastructure\Security\EndpointPolicy;
final readonly class ShopwareProductReader implements ProductReader
{
    public function __construct(private EndpointPolicy $policy) {}
    public function products(string $endpoint,array $credentials,int $page,int $limit,?array $window=null): array
    {
        if ($page<1||$limit<1||$limit>50) throw new \InvalidArgumentException('Invalid page');
        $origin=$this->policy->normalize($endpoint);
        $pin=$this->policy->resolve($origin);
        $token=$this->request($origin,$pin,'/api/oauth/token',['grant_type'=>'client_credentials','client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret']]);
        if (!is_string($token['access_token']??null)||!preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D',$token['access_token'])) throw new \RuntimeException('Invalid OAuth response');
        $criteria=['page'=>$page,'limit'=>$limit,'sort'=>[['field'=>'id','order'=>'ASC']],'includes'=>['product'=>['id','productNumber','name','stock','active','updatedAt','createdAt']]];
        if($window!==null){
            $range=['gte'=>$window['from'],'lt'=>$window['until']];
            $criteria['filter']=[['type'=>'multi','operator'=>'or','queries'=>[
                ['type'=>'range','field'=>'updatedAt','parameters'=>$range],
                ['type'=>'range','field'=>'createdAt','parameters'=>$range],
            ]]];
        }
        $result=$this->request($origin,$pin,'/api/search/product',$criteria,$token['access_token']);
        if (!is_array($result['data']??null)||!array_is_list($result['data'])||count($result['data'])>$limit) throw new \RuntimeException('Invalid product response');
        return $result['data'];
    }
    private function request(string $origin,string $pin,string $path,array $data,?string $token=null): array
    {
        $curl=curl_init($origin.$path);
        $body='';
        $headers=['Content-Type: application/json','Accept: application/json'];
        if ($token!==null) $headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body): int {if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
        try {
            if(curl_exec($curl)===false||curl_getinfo($curl,CURLINFO_RESPONSE_CODE)!==200) throw new \RuntimeException('Shopware request failed');
            $json=json_decode($body,true,512,JSON_THROW_ON_ERROR);
            if(!is_array($json)) throw new \RuntimeException('Invalid response');
            return $json;
        } finally {curl_close($curl);}
    }
}
