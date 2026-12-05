<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Integration\Application\ProductImportRequests;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ImportBatchController
{
    public function __construct(private ProductImportRequests $imports){}
    #[Route('/integration/admin/jobs/{id}/imports',methods:['POST'])]
    public function batch(string $id,Request $request): JsonResponse
    {
        try {$items=$request->toArray()['items']??null;}
        catch(\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid JSON'],400);}
        if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>50)return new JsonResponse(['error'=>'Provide 1 to 50 items'],400);
        $results=[];
        foreach($items as $index=>$item){
            if(!is_array($item)||!is_string($item['external_id']??null)){
                $results[]=['index'=>$index,'status'=>'rejected','error'=>'External ID required'];continue;
            }
            try {$results[]=['index'=>$index,'external_id'=>$item['external_id'],...$this->imports->request($id,$item['external_id'],$item)];}
            catch(\InvalidArgumentException|\DomainException $e){$results[]=['index'=>$index,'external_id'=>$item['external_id'],'status'=>'rejected','error'=>$e->getMessage()];}
        }
        return new JsonResponse(['items'=>$results],200,['Cache-Control'=>'no-store']);
    }
}
