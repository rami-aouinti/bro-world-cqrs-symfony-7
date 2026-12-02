<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Configuration\ConfigurationStore;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class ConfigurationController {
 public function __construct(private ConfigurationStore $store){}
 #[Route('/configuration/public/shop',methods:['GET'])]
 public function publicConfig(Request $request):JsonResponse{
  $data=$this->store->read();$response=new JsonResponse($data);$response->setPublic();$response->setMaxAge(30);$response->setEtag('shop-'.$data['version']);$response->isNotModified($request);return $response;
 }
 #[Route('/configuration/admin/shop',methods:['GET'])]
 public function admin():JsonResponse{return new JsonResponse($this->store->read());}
 #[Route('/configuration/admin/shop',methods:['PUT'])]
 public function update(Request $request):JsonResponse{
  try{return new JsonResponse($this->store->save($request->toArray()));}catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
 }
}
