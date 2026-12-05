<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\{MappingStore,MappingRules};
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class MappingController
{
    public function __construct(private MappingStore $store){}
    #[Route('/integration/admin/connections/{id}/mapping',methods:['GET'])]
    public function get(string $id):JsonResponse
    {
        try{return new JsonResponse($this->store->latest($id),200,['Cache-Control'=>'no-store']);}
        catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
    #[Route('/integration/admin/connections/{id}/mapping',methods:['PUT'])]
    public function save(string $id,Request $request):JsonResponse
    {
        try{
            $d=$request->toArray();
            if(!is_int($d['version']??null)||!is_array($d['rules']??null))throw new \InvalidArgumentException('Version and rules required');
            return new JsonResponse($this->store->save($id,$d['version'],$d['rules']));
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
        catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
    }
    #[Route('/integration/admin/connections/{id}/mapping/preview',methods:['POST'])]
    public function preview(string $id,Request $request):JsonResponse
    {
        try{
            $this->store->latest($id);$d=$request->toArray();
            if(!is_array($d['rules']??null)||!is_array($d['sample']??null))throw new \InvalidArgumentException('Rules and canonical sample required');
            $sample=array_intersect_key($d['sample'],array_flip(MappingRules::SOURCES));
            foreach($sample as $value)if(!is_scalar($value)&&$value!==null)throw new \InvalidArgumentException('Scalar sample fields only');
            $sample+=array_fill_keys(MappingRules::SOURCES,null);
            return new JsonResponse(['before'=>$sample,'after'=>MappingRules::apply($sample,$d['rules'])],200,['Cache-Control'=>'no-store']);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
    }
}
