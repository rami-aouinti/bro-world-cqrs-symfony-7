<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterAutomation;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class NewsletterAutomationController {
 public function __construct(private NewsletterAutomation $automation){}
 #[Route('/marketing/admin/newsletter/automations',methods:['GET'])]
 public function list():JsonResponse{return new JsonResponse($this->automation->list(),200,['Cache-Control'=>'no-store']);}
 #[Route('/marketing/admin/newsletter/automations/{id}',methods:['PUT'])]
 public function create(string $id,Request $r):JsonResponse{return $this->respond(fn()=>$this->automation->create($id,$r->toArray()));}
 #[Route('/marketing/admin/newsletter/automations/{id}/enabled',methods:['POST'])]
 public function toggle(string $id,Request $r):JsonResponse{return $this->respond(function()use($id,$r){$v=$r->toArray()['enabled']??null;if(!is_bool($v))throw new \InvalidArgumentException('Expected boolean');$this->automation->toggle($id,$v);});}
 private function respond(callable $fn):JsonResponse{
  try{$fn();return new JsonResponse(['accepted'=>true]);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid automation'],400);}
  catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException){return new JsonResponse(['error'=>'Automation already exists'],409);}
 }
}
