<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
use App\Integration\Infrastructure\Security\EndpointPolicy;
final readonly class ExternalJsonClient
{
    public function __construct(private EndpointPolicy $policy){}
    public function request(string $endpoint,string $path,?array $body=null,?string $token=null,?string $database=null):array
    {
        $origin=$this->policy->normalize($endpoint);
        $pin=$this->policy->resolve($origin);
        if(!str_starts_with($path,'/api/')&&!preg_match('!^/pimcore-graphql-webservices/[A-Za-z0-9_-]{1,128}\?apikey=[A-Za-z0-9%._~+\-]+$!D',$path)&&!str_starts_with($path,'/json/2/')&&!str_starts_with($path,'/sap/opu/odata/sap/API_PRODUCT_SRV/')||str_contains($path,"\r")||str_contains($path,"\n"))throw new \InvalidArgumentException('Invalid API path');
        $headers=['Accept: application/json'];
        if($database!==null){
            if(!preg_match('/^[A-Za-z0-9_.-]{1,128}$/D',$database))throw new \InvalidArgumentException('Invalid database name');
            $headers[]='X-Odoo-Database: '.$database;
        }
        if($token!==null){
            if(!preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D',$token))throw new \InvalidArgumentException('Invalid bearer token');
            $headers[]='Authorization: Bearer '.$token;
        }
        $curl=curl_init($origin.$path);$response='';
        $options=[CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>$this->policy->protocol($origin),CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$response):int{if(strlen($response)+strlen($chunk)>1048576)return 0;$response.=$chunk;return strlen($chunk);}];
        if($body!==null){$headers[]='Content-Type: application/json';$options[CURLOPT_HTTPHEADER]=$headers;$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=json_encode($body,JSON_THROW_ON_ERROR);}
        curl_setopt_array($curl,$options);
        try{
            if(curl_exec($curl)===false||curl_getinfo($curl,CURLINFO_RESPONSE_CODE)!==200)throw new \RuntimeException('External API request failed');
            $json=json_decode($response,true,512,JSON_THROW_ON_ERROR);
            if(!is_array($json))throw new \RuntimeException('Invalid external response');
            return $json;
        }finally{curl_close($curl);}
    }
}
