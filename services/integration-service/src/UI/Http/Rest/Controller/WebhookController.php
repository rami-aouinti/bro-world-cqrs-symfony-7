<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\WebhookStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class WebhookController
{
    public function __construct(private WebhookStore $store){}
    #[Route('/integration/admin/connections/{id}/webhook',methods:['GET'])]
    public function settings(string $id):JsonResponse
    {
        try{return new JsonResponse($this->store->settings($id),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
    #[Route('/integration/admin/connections/{id}/webhook',methods:['PUT'])]
    public function configure(string $id,Request $r):JsonResponse
    {
        try{$d=$r->toArray();if(!is_bool($d['enabled']??null)||!is_bool($d['rotate']??null))throw new \InvalidArgumentException('Boolean enabled and rotate required');return new JsonResponse($this->store->configure($id,$d['enabled'],$d['rotate']),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
    #[Route('/integration/admin/connections/{id}/webhook/receipts',methods:['GET'])]
    public function receipts(string $id,Request $r):JsonResponse
    {
        try{return new JsonResponse(['items'=>$this->store->receipts($id,$r->query->getInt('page',1))],200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
    #[Route('/integration/webhooks/{id}',methods:['POST'])]
    public function receive(string $id,Request $r):JsonResponse
    {
        try{return new JsonResponse($this->store->receive($id,$r->headers->get('X-Webhook-Timestamp',''),$r->headers->get('X-Webhook-Signature',''),$r->getContent()),202,['Cache-Control'=>'no-store']);}
        catch(\UnexpectedValueException){return new JsonResponse(['error'=>'Invalid webhook'],401);}
        catch(\JsonException|\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid event'],400);}
        catch(\DomainException){return new JsonResponse(['error'=>'Event conflict'],409);}
        catch(\OverflowException){return new JsonResponse(['error'=>'Pending webhook quota exceeded'],429,['Retry-After'=>'60']);}
    }
}
