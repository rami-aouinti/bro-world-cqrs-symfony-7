<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Cart\Infrastructure\CustomerCart;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};
final readonly class CustomerCartController {
 public function __construct(private CustomerCart $carts,private \App\Cart\Infrastructure\CustomerSegments $segments){}
 private function owner(TokenUser $u):string{return hash('sha256',$u->issuer."\n".$u->subject);}
 #[Route('/cart/me',methods:['GET'])]
 public function read(#[CurrentUser] TokenUser $u):JsonResponse{return new JsonResponse($this->carts->read($this->owner($u)),200,['Cache-Control'=>'private, no-store']);}
 #[Route('/cart/me',methods:['PUT'])]
 public function write(#[CurrentUser] TokenUser $u,Request $r):JsonResponse{
  try{return new JsonResponse($this->carts->write($this->owner($u),$r->toArray()),200,['Cache-Control'=>'private, no-store']);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid cart'],400);}
  catch(\DomainException){return new JsonResponse(['error'=>'Cart version conflict'],409);}
 }
 #[IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/cart/admin/customer-segments',methods:['GET'])]
 public function segments(Request $r):JsonResponse{
  try{return new JsonResponse($this->segments->read($r->query->getString('segment','all'),$r->query->getString('currency','EUR'),$r->query->getInt('days',90),$r->query->getInt('minimum_minor',50000),$r->query->getInt('page',1),$r->query->getInt('limit',25)),200,['Cache-Control'=>'private, no-store']);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException){return new JsonResponse(['error'=>'Invalid segment criteria'],400);}
 }
 #[IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/cart/admin/inactive-snapshots',methods:['GET'])]
 public function inactive(Request $r):JsonResponse{
  try{return new JsonResponse($this->carts->candidates($r->query->getInt('minutes',60)),200,['Cache-Control'=>'private, no-store']);}
  catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid inactivity threshold'],400);}
 }

 #[IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/cart/admin/customer-segments/rfm', methods: ['GET'])]
 public function rfm(Request $request): JsonResponse
 {
    $headers = ['Cache-Control' => 'private, no-store'];
    try {
        return new JsonResponse($this->segments->rfm(
            $request->query->getString('currency', 'EUR'),
            $request->query->getInt('minimum_minor', 50000)
        ), 200, $headers);
    } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException) {
        return new JsonResponse(['error' => 'Invalid RFM criteria'], 400, $headers);
    }
 }
}
