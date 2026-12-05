<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SandboxController
{
    public function __construct(private string $token){}
    #[Route('/integration/admin/sandbox/{resource}',requirements:['resource'=>'products|faults'],methods:['GET'])]
    public function list(string $resource):JsonResponse{return $this->proxy('/sandbox/'.$resource);}
    #[Route('/integration/admin/sandbox/{resource}',requirements:['resource'=>'update|faults'],methods:['POST'])]
    public function update(string $resource,Request $request):JsonResponse
    {
        if(strlen($request->getContent())>4096)return new JsonResponse(['error'=>'Request too large'],413);
        try{$body=$request->toArray();}
        catch(\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid JSON'],400);}
        return $this->proxy($resource==='update'?'/sandbox/products/update':'/sandbox/faults',$body);
    }
    private function proxy(string $path,?array $body=null):JsonResponse
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$this->token))return new JsonResponse(['error'=>'Sandbox disabled'],503);
        $curl=curl_init('http://integration-sandbox-service:8080'.$path);$raw='';
        $options=[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->token,'Content-Type: application/json'],CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP,CURLOPT_PROXY=>'',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}];
        if($body!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=json_encode($body,JSON_THROW_ON_ERROR);}
        curl_setopt_array($curl,$options);
        try{
            if(curl_exec($curl)===false)return new JsonResponse(['error'=>'Sandbox unavailable'],502);
            $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
            $data=json_decode($raw,true);
            if(!is_array($data)||$status<200||$status>=500)return new JsonResponse(['error'=>'Sandbox request failed'],502);
            return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);
        }finally{curl_close($curl);}
    }
}
