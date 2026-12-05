<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use Broadway\Repository\AggregateNotFoundException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class PriceStateController
{
    public function __construct(private ProductRepositoryInterface $products){}
    #[Route('/catalog/integrations/products/{id}/price-state',methods:['GET'])]
    public function get(string $id):JsonResponse
    {
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid product ID'],400);
        try{$p=$this->products->get($id);}
        catch(AggregateNotFoundException){return new JsonResponse(['error'=>'Product not found'],404);}
        return new JsonResponse(['product_id'=>$id,'version'=>$p->getPlayhead(),'cents'=>$p->price()->cents,'currency'=>$p->price()->currency,'status'=>$p->status()->value],200,['Cache-Control'=>'no-store']);
    }
}
