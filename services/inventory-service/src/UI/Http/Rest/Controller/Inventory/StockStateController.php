<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Inventory;
use App\Inventory\Domain\Repository\StockRepository;
use Broadway\Repository\AggregateNotFoundException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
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
}
