<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Pricing\ManagePricing;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
#[Route('/catalog/pricing/{id}/promotions')]
final readonly class PricingController {
 public function __construct(private ManagePricing $pricing,private \Symfony\Bundle\SecurityBundle\Security $security){}
 #[Route('',methods:['GET'])]
 public function list(string $id):JsonResponse{return new JsonResponse(['items'=>$this->pricing->list($id)]);}
 #[Route('',methods:['POST'])]
 public function create(string $id,Request $r):JsonResponse{return new JsonResponse($this->pricing->save($id,null,$r->toArray(),$this->actor()),201);}
 #[Route('/{promotion}',methods:['PUT'])]
 public function update(string $id,string $promotion,Request $r):JsonResponse{return new JsonResponse($this->pricing->save($id,$promotion,$r->toArray(),$this->actor()));}
 private function actor():?string{$user=$this->security->getUser();return $user===null?null:hash('sha256',$user->getUserIdentifier());}
}
