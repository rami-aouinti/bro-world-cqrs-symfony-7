<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Pricing\ManageTiers;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class TierController {
 public function __construct(private ManageTiers $tiers){}
 #[Route('/catalog/pricing/{id}/tiers',methods:['GET'])]
 public function get(string $id):JsonResponse{return new JsonResponse(['tiers'=>$this->tiers->list($id)]);}
 #[Route('/catalog/pricing/{id}/tiers',methods:['PUT'])]
 public function put(string $id,Request $r):JsonResponse{return new JsonResponse(['tiers'=>$this->tiers->save($id,$r->toArray())]);}
}
