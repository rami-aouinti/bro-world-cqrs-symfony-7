<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Reviews\ManageReviews;
use BroWorld\Core\Security\TokenUser;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class ReviewController {
 public function __construct(private ManageReviews $reviews){}
 #[Route('/catalog/public/reviews/{id}',methods:['GET'])]
 public function publicList(string $id,Request $r):JsonResponse{
  if(!$this->reviews->visible($id))return new JsonResponse(['error'=>'Product not found'],404);
  return new JsonResponse($this->reviews->publicList($id,$r->query->getInt('page',1)));
 }
 #[Route('/catalog/reviews/products/{id}/mine',methods:['GET'])]
 public function mine(string $id,#[CurrentUser] TokenUser $user):JsonResponse{return new JsonResponse(['review'=>$this->reviews->mine($id,$user)]);}
 #[Route('/catalog/reviews/products/{id}/mine',methods:['PUT'])]
 public function submit(string $id,Request $r,#[CurrentUser] TokenUser $user):JsonResponse{return new JsonResponse($this->reviews->submit($id,$user,$r->toArray()));}
 #[Route('/catalog/reviews/products/{id}/mine',methods:['DELETE'])]
 public function withdraw(string $id,#[CurrentUser] TokenUser $user):JsonResponse{$this->reviews->withdraw($id,$user);return new JsonResponse(null,204);}
 #[Route('/catalog/reviews/admin',methods:['GET'])]
 public function admin(Request $r):JsonResponse{return new JsonResponse($this->reviews->moderation($r->query->getString('status','pending'),$r->query->getInt('page',1)));}
 #[Route('/catalog/reviews/admin/{id}',methods:['PUT'])]
 public function moderate(string $id,Request $r,#[CurrentUser] TokenUser $user):JsonResponse{return new JsonResponse($this->reviews->moderate($id,$user,$r->toArray()));}
}
