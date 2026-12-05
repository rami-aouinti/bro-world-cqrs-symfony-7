<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Cart\Infrastructure\CartRecovery;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};
final readonly class CartRecoveryController{
 public function __construct(private CartRecovery $recovery){}
 private function owner(TokenUser $u):string{return hash('sha256',$u->issuer."\n".$u->subject);}
 private function response(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'private, no-store']);}
 #[Route('/cart/me/recovery-consent',methods:['GET'])]
 public function read(#[CurrentUser] TokenUser $u):JsonResponse{return $this->response($this->recovery->consent($this->owner($u)));}
 #[Route('/cart/me/recovery-consent',methods:['PUT'])]
 public function write(#[CurrentUser] TokenUser $u,Request $r):JsonResponse{
  try{return $this->response($this->recovery->setConsent($this->owner($u),$u->email,$r->toArray()));}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return $this->response(['error'=>'Verified email and explicit consent required'],400);}
 }
 #[IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/cart/admin/recovery',methods:['GET'])]
 public function stats():JsonResponse{return $this->response($this->recovery->stats());}
 #[IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/cart/admin/recovery-check/{id}',methods:['PUT'])]
 public function check(string $id,Request $r):JsonResponse{
  $recipient=$r->toArray()['recipient']??null;
  if(!\Ramsey\Uuid\Uuid::isValid($id)||!is_string($recipient))return $this->response(['error'=>'Invalid request'],400);
  return $this->response(['eligible'=>$this->recovery->eligible($id,$recipient)]);
 }
}
