<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
use App\Integration\Domain\Connector\ProductReader;
use App\Integration\Infrastructure\Security\EndpointPolicy;
final class ShopwareProductReader implements ProductReader
{
    private array $tokens=[];
    public function __construct(private readonly EndpointPolicy $policy) {}
    public function products(string $endpoint,array $credentials,int $page,int $limit,?array $window=null): array
    {
        if ($page<1||$limit<1||$limit>50) throw new \InvalidArgumentException('Invalid page');
        $origin=$this->policy->normalize($endpoint);
        $pin=$this->policy->resolve($origin);
        $key=hash('sha256',json_encode([$origin,$credentials['client_id'],$credentials['client_secret']],JSON_THROW_ON_ERROR));
        $token=$this->token($origin,$pin,$credentials,$key);
        $criteria=['page'=>$page,'limit'=>$limit,'sort'=>[['field'=>'id','order'=>'ASC']],'includes'=>['product'=>['id','productNumber','name','stock','active','updatedAt','createdAt']]];
        if($window!==null){
            $range=['gte'=>$window['from'],'lt'=>$window['until']];
            $criteria['filter']=[['type'=>'multi','operator'=>'or','queries'=>[
                ['type'=>'range','field'=>'updatedAt','parameters'=>$range],
                ['type'=>'range','field'=>'createdAt','parameters'=>$range],
            ]]];
        }
        try{$result=$this->request($origin,$pin,'/api/search/product',$criteria,$token);}
        catch(\RuntimeException $e){
            if($e->getCode()!==401)throw $e;
            unset($this->tokens[$key]);
            $result=$this->request($origin,$pin,'/api/search/product',$criteria,$this->token($origin,$pin,$credentials,$key));
        }
        if (!is_array($result['data']??null)||!array_is_list($result['data'])||count($result['data'])>$limit) throw new \RuntimeException('Invalid product response');
        return $result['data'];
    }
    private function token(string $origin,string $pin,array $credentials,string $key):string
    {
        $now=time();
        foreach($this->tokens as $k=>$entry)if($entry['expires']<=$now)unset($this->tokens[$k]);
        if(isset($this->tokens[$key]))return $this->tokens[$key]['token'];
        $response=$this->request($origin,$pin,'/api/oauth/token',['grant_type'=>'client_credentials','client_id'=>$credentials['client_id'],'client_secret'=>$credentials['client_secret']]);
        $token=$response['access_token']??null;
        if(!is_string($token)||!preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D',$token))throw new \RuntimeException('Invalid OAuth response');
        $ttl=$response['expires_in']??0;
        if(is_int($ttl)&&$ttl>30){
            if(count($this->tokens)>=32)array_shift($this->tokens);
            $this->tokens[$key]=['token'=>$token,'expires'=>$now+min($ttl,3600)-30];
        }
        return $token;
    }
    private function request(string $origin,string $pin,string $path,array $data,?string $token=null): array
    {
        $curl=curl_init($origin.$path);
        $body='';
        $headers=['Content-Type: application/json','Accept: application/json'];
        if ($token!==null) $headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>$this->policy->protocol($origin),CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body): int {if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
        try {
            if(curl_exec($curl)===false){
                if(in_array(curl_errno($curl),[CURLE_COULDNT_CONNECT,CURLE_OPERATION_TIMEDOUT,CURLE_SEND_ERROR,CURLE_RECV_ERROR],true))throw new ShopwareTemporaryFailure('network_unavailable');
                throw new \RuntimeException('Shopware request failed');
            }
            $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            if($status===429)throw new ShopwareTemporaryFailure('provider_throttled');
            if(in_array($status,[502,503,504],true))throw new ShopwareTemporaryFailure('provider_unavailable');
            if($status!==200)throw new \RuntimeException('Shopware request failed',$status);
            $json=json_decode($body,true,512,JSON_THROW_ON_ERROR);
            if(!is_array($json)) throw new \RuntimeException('Invalid response');
            return $json;
        } finally {curl_close($curl);}
    }
}
