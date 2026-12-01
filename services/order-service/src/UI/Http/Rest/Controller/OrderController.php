<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\Checkout;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class OrderController {
 public function __construct(private Checkout $checkout,private Connection $db){}
 private function owner(TokenUser $u):string{return hash('sha256',$u->issuer."\n".$u->subject);}
 #[Route('/orders/{id}',methods:['PUT'])]
 public function create(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{return new JsonResponse($this->checkout->create($id,$this->owner($u),$r->toArray()));}
 #[Route('/orders/{id}',methods:['GET'])]
 public function read(string $id,#[CurrentUser] TokenUser $u):JsonResponse{$row=$this->checkout->read($id,$this->owner($u));return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);}
 #[Route('/orders/{id}/checkout',methods:['POST'])]
 public function pay(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  try{$row=$this->checkout->advance($id,$this->owner($u),$r->toArray()['choice']??'');return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);}catch(\RuntimeException $e){return new JsonResponse(['error'=>'Checkout interrupted. Retry this order.'],503);}
 }
 #[Route('/orders',methods:['GET'])]
 public function list(#[CurrentUser] TokenUser $u):JsonResponse{return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,status,cents,currency,created_at FROM shop_orders WHERE owner_hash=? ORDER BY created_at DESC LIMIT 100',[$this->owner($u)])]);}
 #[Route('/orders/admin',methods:['GET'],priority:10)]
 public function admin():JsonResponse{return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,status,cents,currency,created_at FROM shop_orders ORDER BY created_at DESC LIMIT 100')]);}
}
