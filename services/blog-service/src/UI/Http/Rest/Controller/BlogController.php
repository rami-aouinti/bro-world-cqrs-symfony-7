<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Blog\PageStore;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class BlogController {
 public function __construct(private PageStore $store){}
 #[Route('/blog/public/pages',methods:['GET'])]
 public function pages():JsonResponse{return new JsonResponse(['items'=>$this->store->pages(true)]);}
 #[Route('/blog/public/pages/{slug}',methods:['GET'])]
 public function page(string $slug):JsonResponse{$p=$this->store->page($slug);return new JsonResponse($p??['error'=>'Page not found'],$p?200:404);}
 #[Route('/blog/public/footer',methods:['GET'])]
 public function footer():JsonResponse{return new JsonResponse(['pages'=>$this->store->pages(true),'settings'=>$this->store->footer()['settings']]);}
 #[Route('/blog/admin/pages',methods:['GET'])]
 public function adminPages():JsonResponse{return new JsonResponse(['items'=>$this->store->pages(false)]);}
 #[Route('/blog/admin/pages',methods:['POST'])]
 public function create(Request $r):JsonResponse{return $this->write(fn()=>$this->store->save(null,$r->toArray()),201);}
 #[Route('/blog/admin/pages/{id}',methods:['PUT'])]
 public function update(string $id,Request $r):JsonResponse{return $this->write(fn()=>$this->store->save($id,$r->toArray()));}
 #[Route('/blog/admin/pages/{id}',methods:['DELETE'])]
 public function delete(string $id,Request $r):JsonResponse{return $this->write(function()use($id,$r){$this->store->delete($id,$r->query->getInt('version'));return null;},204);}
 #[Route('/blog/admin/footer',methods:['GET'])]
 public function adminFooter():JsonResponse{return new JsonResponse($this->store->footer());}
 #[Route('/blog/admin/footer',methods:['PUT'])]
 public function updateFooter(Request $r):JsonResponse{return $this->write(fn()=>$this->store->saveFooter($r->toArray()));}
 private function write(callable $fn,int $status=200):JsonResponse{
  try{return new JsonResponse($fn(),$status);}catch(UniqueConstraintViolationException){return new JsonResponse(['error'=>'Slug already exists'],409);}catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}catch(\InvalidArgumentException $e){return new JsonResponse(['error'=>$e->getMessage()],400);}
 }
}
