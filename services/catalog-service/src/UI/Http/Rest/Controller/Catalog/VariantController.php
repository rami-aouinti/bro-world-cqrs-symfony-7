<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Variants\ManageVariants;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class VariantController {
 public function __construct(private ManageVariants $variants){}
 #[Route('/catalog/attributes',methods:['GET'])]
 public function definitions():JsonResponse{return new JsonResponse($this->variants->definitions());}
 #[Route('/catalog/attributes/{type}',requirements:['type'=>'groups|attributes|options'],methods:['POST'])]
 public function createDefinition(string $type,Request $r):JsonResponse{return new JsonResponse($this->variants->createDefinition($type,$r->toArray()),201);}
 #[Route('/catalog/attributes/products/{id}',methods:['GET'])]
 public function attributes(string $id):JsonResponse{return new JsonResponse(['items'=>$this->variants->attributes($id)]);}
 #[Route('/catalog/attributes/products/{id}',methods:['PUT'])]
 public function assign(string $id,Request $r):JsonResponse{$ids=$r->toArray()['option_ids']??null;if(!is_array($ids))throw new \InvalidArgumentException('option_ids required');return new JsonResponse(['items'=>$this->variants->assign($id,$ids)]);}
 #[Route('/catalog/variants/{id}',methods:['GET'])]
 public function family(string $id):JsonResponse{return new JsonResponse($this->variants->family($id));}
 #[Route('/catalog/variants/{id}',methods:['POST'])]
 public function create(string $id,Request $r):JsonResponse{return new JsonResponse($this->variants->create($id,$r->toArray()),201);}
}
