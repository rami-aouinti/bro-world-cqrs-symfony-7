<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;

use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
#[Route('/integration/admin/saas-sandbox')]
final readonly class SaasSandboxController
{
    public function __construct(#[\SensitiveParameter] private string $secret) {}

    #[Route('/{tenant}/catalog', requirements:['tenant'=>'tenant-a|tenant-b'], methods:['GET'])]
    public function catalog(string $tenant): JsonResponse
    {
        return $this->proxy(['tenant'=>$tenant,'action'=>'inspect']);
    }

    #[Route('/{tenant}/control', requirements:['tenant'=>'tenant-a|tenant-b'], methods:['POST'])]
    public function control(string $tenant,Request $request): JsonResponse
    {
        if ($request->getContentTypeFormat()!=='json'||strlen($request->getContent())>4096) return $this->error(400);
        try {
            $b=$request->toArray();
            if (($b['action']??null)==='fault' && in_array($b['code']??null,[401,403,429,503],true) && is_int($b['count']??null) && $b['count']>=0 && $b['count']<=10) {
                return $this->proxy(['tenant'=>$tenant,'action'=>'fault','code'=>$b['code'],'count'=>$b['count']]);
            }
            if (($b['action']??null)==='product' && is_string($b['id']??null) && preg_match('/^[a-f0-9]{32}$/D',$b['id']) && is_int($b['stock']??null) && $b['stock']>=0 && $b['stock']<=1000000 && is_bool($b['visible']??null)) {
                return $this->proxy(['tenant'=>$tenant,'action'=>'product','id'=>$b['id'],'stock'=>$b['stock'],'visible'=>$b['visible']]);
            }
        } catch (\Throwable) { return $this->error(400); }
        return $this->error(400);
    }

    private function proxy(array $payload): JsonResponse
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$this->secret)) return $this->error(503);
        $c=curl_init('http://saas-demo-provider:8080/sandbox/control');
        $raw='';
        curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$this->secret],CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP,CURLOPT_PROXY=>'',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>1048576)return 0;$raw.=$chunk;return strlen($chunk);}]);
        try {
            if(curl_exec($c)===false)return $this->error(502);
            $status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
            $data=json_decode($raw,true);
            if ($status!==200||!is_array($data)) return $this->error(in_array($status,[400,404],true)?$status:502);
            return new JsonResponse($data,200,['Cache-Control'=>'private, no-store']);
        } finally {curl_close($c);}
    }

    private function error(int $status): JsonResponse
    {
        return new JsonResponse(['error'=>match($status){400=>'Invalid sandbox request',404=>'Sandbox product not found',503=>'SaaS sandbox disabled',default=>'SaaS sandbox unavailable'}],$status,['Cache-Control'=>'private, no-store']);
    }
}
