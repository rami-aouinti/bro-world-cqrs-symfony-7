<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\WorkflowRepository;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class WorkflowController{
 public function __construct(private WorkflowRepository $workflows){}
 #[Route('/marketing/admin/workflows',methods:['GET'])]
 public function list():JsonResponse{return new JsonResponse($this->workflows->list(),200,['Cache-Control'=>'no-store']);}
 #[Route('/marketing/admin/workflows/{id}',methods:['PUT'])]
 public function save(string $id,Request $r):JsonResponse{
  try{return new JsonResponse($this->workflows->save($id,$r->toArray()),200,['Cache-Control'=>'no-store']);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
  catch(\DomainException){return new JsonResponse(['error'=>'Workflow version conflict'],409);}
 }
}
