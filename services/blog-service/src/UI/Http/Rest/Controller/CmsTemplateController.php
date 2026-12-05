<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Blog\Infrastructure\CmsTemplateRepository;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
#[Route('/blog/admin/templates')]
final readonly class CmsTemplateController
{
 public function __construct(private CmsTemplateRepository $templates){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'private, no-store']);}
 #[Route('',methods:['GET'])]
 public function list(Request $r):JsonResponse{return $this->json($this->templates->list(mb_substr($r->query->getString('q'),0,100),mb_substr($r->query->getString('category'),0,80),$r->query->getInt('page',1)));}
 #[Route('',methods:['POST'])]
 public function create(Request $r):JsonResponse{return $this->save(null,$r);}
 #[Route('/{id}',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['PUT'])]
 public function update(string $id,Request $r):JsonResponse{return $this->save($id,$r);}
 private function save(?string $id,Request $r):JsonResponse{
  if(strlen($r->getContent())>150000)return $this->json(['error'=>'Template too large'],413);
  try{return $this->json($this->templates->save($id,$r->toArray()),$id===null?201:200);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return $this->json(['error'=>'Invalid template'],400);}
  catch(\DomainException $e){return $this->json(['error'=>$e->getMessage()],409);}
 }
 #[Route('/{id}',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['DELETE'])]
 public function delete(string $id,Request $r):JsonResponse{
  try{$this->templates->delete($id,$r->query->getInt('version'));return $this->json(['deleted'=>true]);}
  catch(\InvalidArgumentException){return $this->json(['error'=>'Invalid version'],400);}
  catch(\DomainException $e){return $this->json(['error'=>$e->getMessage()],409);}
 }
 #[Route('/{id}/history',requirements:['id'=>'[a-fA-F0-9-]{36}'],methods:['GET'])]
 public function history(string $id):JsonResponse{return $this->json($this->templates->history($id));}
}
