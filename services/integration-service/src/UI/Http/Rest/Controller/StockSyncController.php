<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\StockSyncRequestStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class StockSyncController
{
    public function __construct(private StockSyncRequestStore $store){}
    #[Route('/integration/admin/stock-requests',methods:['GET'])]
    public function list(Request $r):JsonResponse{return new JsonResponse(['items'=>$this->store->list($r->query->getInt('page',1))],200,['Cache-Control'=>'no-store']);}
    #[Route('/integration/admin/connections/{id}/stock-requests',methods:['POST'])]
    public function create(string $id,Request $r):JsonResponse
    {
        try{return new JsonResponse($this->store->request($id,$r->headers->get('Idempotency-Key',''),$r->toArray()),202,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
}
