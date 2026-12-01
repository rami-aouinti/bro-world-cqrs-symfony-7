<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Content\ManageContent;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
#[Route('/catalog/content/{id}')]
final readonly class ContentController {
 public function __construct(private ManageContent $content){}
 #[Route('',methods:['GET'])]
 public function read(string $id):JsonResponse{return new JsonResponse($this->content->content($id));}
 #[Route('',methods:['PUT'])]
 public function save(string $id,Request $r):JsonResponse{return new JsonResponse($this->content->save($id,$r->toArray()));}
 #[Route('/history',methods:['GET'])]
 public function history(string $id):JsonResponse{return new JsonResponse(['items'=>$this->content->history($id)]);}
 #[Route('/suppliers',methods:['GET'])]
 public function suppliers(string $id):JsonResponse{return new JsonResponse(['items'=>$this->content->suppliers($id)]);}
 #[Route('/suppliers/{supplier}',methods:['PUT'])]
 public function supplier(string $id,string $supplier,Request $r):JsonResponse{return new JsonResponse(['items'=>$this->content->supplier($id,$supplier,$r->toArray())]);}
 #[Route('/suppliers/{supplier}',methods:['DELETE'])]
 public function remove(string $id,string $supplier):JsonResponse{$this->content->removeSupplier($id,$supplier);return new JsonResponse(null,204);}
}
