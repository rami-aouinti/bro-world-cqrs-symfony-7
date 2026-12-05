<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class SandboxController
{
    public function __construct(private string $token,private \Doctrine\DBAL\Connection $db,private \App\Integration\Infrastructure\Security\CredentialVault $vault,private \App\Integration\Application\WebhookStore $webhooks){}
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
    #[Route('/integration/admin/sandbox/webhook-connections',methods:['GET'])]
    public function connections():JsonResponse
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$this->token))return new JsonResponse(['error'=>'Sandbox disabled'],503);
        return new JsonResponse(['items'=>$this->db->fetchAllAssociative("SELECT c.id,c.name,c.connector FROM integration_connections c JOIN integration_webhooks h ON h.connection_id=c.id AND h.enabled=1 WHERE c.endpoint=? AND c.enabled=1 ORDER BY c.name",[\App\Integration\Infrastructure\Security\EndpointPolicy::SANDBOX])],200,['Cache-Control'=>'no-store']);
    }
    #[Route('/integration/admin/sandbox/webhook-test',methods:['POST'])]
    public function webhook(Request $request):JsonResponse
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$this->token))return new JsonResponse(['error'=>'Sandbox disabled'],503);
        try{
            $data=$request->toArray();$id=$data['connection_id']??null;$event=$data['event_id']??null;
            if(!is_string($id)||!\Ramsey\Uuid\Uuid::isValid($id)||!is_string($event)||!preg_match('/^[A-Za-z0-9._:-]{1,128}$/D',$event))throw new \InvalidArgumentException('Invalid test identity');
            $cipher=$this->db->fetchOne("SELECT h.secret_ciphertext FROM integration_webhooks h JOIN integration_connections c ON c.id=h.connection_id WHERE c.id=? AND c.endpoint=? AND c.enabled=1 AND h.enabled=1",[$id,\App\Integration\Infrastructure\Security\EndpointPolicy::SANDBOX]);
            if(!$cipher)return new JsonResponse(['error'=>'Enable sandbox connection and webhook first'],409);
            $secret=$this->vault->decrypt($cipher,'webhook|'.$id)['secret'];
            $timestamp=(string)time();$body=json_encode(['event_id'=>$event,'type'=>'catalog.changed'],JSON_THROW_ON_ERROR);
            $signature='sha256='.hash_hmac('sha256',$timestamp.'.'.$body,$secret);
            $result=$this->webhooks->receive($id,$timestamp,$signature,$body);
            return new JsonResponse($result,202,['Cache-Control'=>'no-store']);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\UnexpectedValueException|\DomainException){return new JsonResponse(['error'=>'Webhook rejected'],409);}
        catch(\OverflowException){return new JsonResponse(['error'=>'Pending quota exceeded'],429);}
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
