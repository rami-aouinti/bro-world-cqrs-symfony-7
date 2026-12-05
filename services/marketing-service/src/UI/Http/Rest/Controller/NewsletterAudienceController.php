<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Infrastructure\NewsletterAudience;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class NewsletterAudienceController {
 public function __construct(private NewsletterAudience $audience){}
 #[Route('/marketing/admin/newsletter/plans/{id}/approve',methods:['POST'])]
 public function approve(string $id):JsonResponse{return $this->respond(function()use($id){$this->audience->approve($id);return ['accepted'=>true];});}
 #[Route('/marketing/admin/newsletter/plans/{id}/send-now',methods:['POST'])]
 public function sendNow(string $id):JsonResponse{return $this->respond(function()use($id){$this->audience->scheduleAction($id,null,true);return ['accepted'=>true];});}
 #[Route('/marketing/admin/newsletter/plans/{id}/reschedule',methods:['POST'])]
 public function reschedule(string $id,\Symfony\Component\HttpFoundation\Request $r):JsonResponse{return $this->respond(function()use($id,$r){$this->audience->scheduleAction($id,$r->toArray()['scheduled_at']??null,false);return ['accepted'=>true];});}
 #[Route('/marketing/admin/newsletter/plans/{id}/deliveries',methods:['GET'])]
 public function summary(string $id):JsonResponse{return $this->respond(fn()=>$this->audience->summary($id));}
 private function respond(callable $fn):JsonResponse {
  $headers=['Cache-Control'=>'private, no-store'];
  try{return new JsonResponse($fn(),200,$headers);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid plan'],400,$headers);}
  catch(\DomainException){return new JsonResponse(['error'=>'Plan conflict'],409,$headers);}
 }
}
