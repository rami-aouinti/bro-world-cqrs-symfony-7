<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Bundles\ManageBundles;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class BundleController {
 public function __construct(private ManageBundles $bundles){}
 #[Route('/catalog/bundles/{id}',methods:['GET'])]
 public function get(string $id):JsonResponse{return new JsonResponse(['components'=>$this->bundles->definition($id)]);}
 #[Route('/catalog/bundles/{id}',methods:['PUT'])]
 public function put(string $id,Request $r):JsonResponse{return new JsonResponse(['components'=>$this->bundles->save($id,$r->toArray())]);}
}
