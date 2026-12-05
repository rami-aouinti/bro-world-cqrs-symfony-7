<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\SyncPolicyStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class SyncPolicyController
{
    public function __construct(private SyncPolicyStore $policies){}
    #[Route('/integration/admin/connections/{id}/policy',methods:['GET'])]
    public function get(string $id):JsonResponse
    {
        try{return new JsonResponse($this->policies->get($id),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
    #[Route('/integration/admin/connections/{id}/policy',methods:['PUT'])]
    public function save(string $id,Request $request):JsonResponse
    {
        try{
            $data=$request->toArray();
            if(!is_array($data['policy']??null)||!is_int($data['version']??null))throw new \InvalidArgumentException('Policy and version required');
            return new JsonResponse($this->policies->save($id,$data['policy'],$data['version']));
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
}
