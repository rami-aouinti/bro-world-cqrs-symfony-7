<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\{JobStore,StagingStore};
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class StagingController
{
    public function __construct(private JobStore $jobs,private StagingStore $store){}
    #[Route('/integration/admin/jobs/{id}/staged-products',methods:['GET'])]
    public function products(string $id,Request $request): JsonResponse
    {
        $job=$this->jobs->get($id);
        if(!$job||!in_array($job['operation'],['products.stage','products.delta'],true))return new JsonResponse(['error'=>'Not found'],404,['Cache-Control'=>'no-store']);
        $page=max(1,min(100000,$request->query->getInt('page',1)));
        return new JsonResponse(['page'=>$page,'summary'=>$this->store->summary($id),'items'=>$this->store->products($id,$page)],200,['Cache-Control'=>'no-store']);
    }
}
