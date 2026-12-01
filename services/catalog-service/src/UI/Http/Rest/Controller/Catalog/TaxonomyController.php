<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Taxonomy\ManageTaxonomy;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class TaxonomyController {
 public function __construct(private ManageTaxonomy $taxonomy){}
 #[Route('/catalog/taxonomy/{type}',requirements:['type'=>'categories|brands'],methods:['GET'])]
 public function list(string $type):JsonResponse{return new JsonResponse(['items'=>$this->taxonomy->list($type)]);}
 #[Route('/catalog/public/{type}',requirements:['type'=>'categories|brands'],methods:['GET'])]
 public function publicList(string $type):JsonResponse{return new JsonResponse(['items'=>$this->taxonomy->list($type,true)]);}
 #[Route('/catalog/taxonomy/{type}',requirements:['type'=>'categories|brands'],methods:['POST'])]
 public function create(string $type,Request $r):JsonResponse{return new JsonResponse($this->taxonomy->save($type,null,$r->toArray()),201);}
 #[Route('/catalog/taxonomy/{type}/{id}',requirements:['type'=>'categories|brands'],methods:['PUT'])]
 public function update(string $type,string $id,Request $r):JsonResponse{return new JsonResponse($this->taxonomy->save($type,$id,$r->toArray()));}
 #[Route('/catalog/taxonomy/products/{id}',methods:['GET'])]
 public function assignments(string $id):JsonResponse{return new JsonResponse($this->taxonomy->assignments($id));}
 #[Route('/catalog/taxonomy/products/{id}',methods:['PUT'])]
 public function assign(string $id,Request $r):JsonResponse{return new JsonResponse($this->taxonomy->assign($id,$r->toArray()));}
}
