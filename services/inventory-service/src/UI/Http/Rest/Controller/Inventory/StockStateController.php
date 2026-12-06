<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Inventory;
use App\Inventory\Domain\Repository\StockRepository;
use Broadway\Repository\AggregateNotFoundException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class StockStateController
{
    public function __construct(private StockRepository $stocks){}
    #[Route('/inventory/integrations/products/{id}/stock-state',methods:['GET'])]
    public function get(string $id):JsonResponse
    {
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid product ID'],400);
        try{$state=$this->stocks->get($id)->state();}
        catch(AggregateNotFoundException){return new JsonResponse(['error'=>'Stock not found'],404);}
        return new JsonResponse($state,200,['Cache-Control'=>'no-store']);
    }

    #[Route('/inventory/integrations/checkout-availability',methods:['POST'])]
    public function batch(Request $request): JsonResponse
    {
        $headers=['Cache-Control'=>'no-store'];
        try{$ids=$request->toArray()['ids']??null;}
        catch(\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid product IDs'],400,$headers);}
        if(!is_array($ids)||!array_is_list($ids)||count($ids)<1||count($ids)>30)return new JsonResponse(['error'=>'Expected 1 to 30 product IDs'],400,$headers);
        $seen=[];
        foreach($ids as $id){
            if(!is_string($id)||!Uuid::isValid($id)||isset($seen[strtolower($id)]))return new JsonResponse(['error'=>'Invalid or duplicate product ID'],400,$headers);
            $seen[strtolower($id)]=true;
        }
        $items=[];
        foreach(array_keys($seen) as $id){
            try{$state=$this->stocks->get($id)->state();}
            catch(AggregateNotFoundException){$items[]=['id'=>$id,'available'=>0,'closed'=>true];continue;}
            $items[]=['id'=>$id,'available'=>$state['available'],'closed'=>$state['closed']];
        }
        return new JsonResponse(['items'=>$items],200,$headers);
    }
}
