<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Connector;
use App\Integration\Infrastructure\Security\EndpointPolicy;
final readonly class PimcoreAssetReader
{
    public function __construct(private EndpointPolicy $policy){}
    public static function path(string $origin,string $value):string
    {
        if(str_starts_with($value,$origin.'/'))$value=substr($value,strlen($origin));
        if(strlen($value)>1000||!preg_match('~^/(?:[A-Za-z0-9_-][A-Za-z0-9_.-]*/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.(?:jpg|jpeg|png|webp)$~iD',$value))throw new \InvalidArgumentException('Expected a same-origin image path');
        return $value;
    }
    public function read(string $origin,string $value):array
    {
        $origin=$this->policy->normalize($origin);
        $path=self::path($origin,$value);
        $pin=$this->policy->resolve($origin);
        $data='';$curl=curl_init($origin.$path);
        curl_setopt_array($curl,[CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>$this->policy->protocol($origin),CURLOPT_RESOLVE=>[$pin],CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$data):int{if(strlen($data)+strlen($chunk)>750000)return 0;$data.=$chunk;return strlen($chunk);}]);
        try{
            if(curl_exec($curl)===false||curl_getinfo($curl,CURLINFO_RESPONSE_CODE)!==200)throw new \RuntimeException('Pimcore asset retrieval failed');
            $info=@getimagesizefromstring($data);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($data);
            if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$info['mime']!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000)throw new \InvalidArgumentException('Unsupported image');
            return ['data'=>base64_encode($data),'sha256'=>hash('sha256',$data),'mime'=>$mime];
        }finally{curl_close($curl);}
    }
}
