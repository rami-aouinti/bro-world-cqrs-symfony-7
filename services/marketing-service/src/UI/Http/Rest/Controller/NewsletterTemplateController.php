<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterTemplates;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class NewsletterTemplateController {
 public function __construct(private NewsletterTemplates $templates,private \App\Marketing\Infrastructure\NewsletterAudience $audience,private \App\Marketing\Infrastructure\NewsletterDelivery $delivery){}
 #[Route('/marketing/admin/newsletter/templates',methods:['GET'])]
 public function list():JsonResponse{return $this->respond(fn()=>$this->templates->list());}
 #[Route('/marketing/admin/newsletter/templates/{id}',methods:['PUT'])]
 public function save(string $id,Request $r):JsonResponse{return $this->respond(fn()=>$this->templates->save($id,$r->toArray()));}
 #[Route('/marketing/admin/newsletter/plans',methods:['GET'])]
 public function plans():JsonResponse{return $this->respond(fn()=>$this->templates->plans());}
 #[Route('/marketing/admin/newsletter/plans/{id}',methods:['PUT'])]
 public function plan(string $id,Request $r):JsonResponse{return $this->respond(fn()=>$this->templates->plan($id,$r->toArray()));}
 #[Route('/marketing/admin/newsletter/plans/{id}/cancel',methods:['POST'])]
 public function cancel(string $id):JsonResponse{return $this->respond(function()use($id){$this->audience->cancel($id);return ['accepted'=>true];});}
 #[Route('/marketing/admin/newsletter/test-email/{id}',methods:['PUT'])]
 public function testEmail(string $id,Request $r):JsonResponse{
  try{return $this->respond(fn()=>$this->delivery->testEmail($id,$r->toArray()));}
  catch(\RuntimeException){return new JsonResponse(['error'=>'Test notification handoff failed'],502,['Cache-Control'=>'private, no-store']);}
 }
 #[Route('/marketing/admin/newsletter/preview',methods:['POST'])]
 public function preview(Request $r):JsonResponse{return $this->respond(function()use($r){$data=\App\Marketing\Domain\NewsletterTemplate::validate($r->toArray());return ['html'=>\App\Marketing\Domain\NewsletterBlocks::render($data['blocks'],$data['locale']),'text'=>\App\Marketing\Domain\NewsletterBlocks::plain($data['blocks'])];});}
 private function respond(callable $fn):JsonResponse{
  $headers=['Cache-Control'=>'private, no-store'];
  try{return new JsonResponse($fn(),200,$headers);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid newsletter template or plan'],400,$headers);}
  catch(\DomainException|\Doctrine\DBAL\Exception\UniqueConstraintViolationException){return new JsonResponse(['error'=>'Version or record conflict'],409,$headers);}
 }
}
