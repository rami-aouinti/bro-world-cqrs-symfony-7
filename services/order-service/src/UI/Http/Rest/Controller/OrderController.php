<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\Checkout;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Ramsey\Uuid\Uuid;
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
 #[Route('/orders/admin/{id}',methods:['GET'],priority:10)]
 public function adminDetail(string $id):JsonResponse {
  if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid order ID'],400);
  $order=$this->db->fetchAssociative('SELECT id,status,cents,currency,items,shipping,payment_choice,last_error,created_at FROM shop_orders WHERE id=?',[strtolower($id)]);
  if(!$order)return new JsonResponse(['error'=>'Order not found'],404);
  $order['items']=json_decode($order['items'],true,512,JSON_THROW_ON_ERROR);
  $order['shipping']=json_decode($order['shipping'],true,512,JSON_THROW_ON_ERROR);
  $order['steps']=$this->db->fetchAllAssociative('SELECT product_id,quantity,status FROM order_steps WHERE order_id=? ORDER BY product_id',[$order['id']]);
  $order['coupon']=$this->db->fetchAssociative('SELECT code,discount_cents FROM order_coupon_claims WHERE order_id=?',[$order['id']])?:null;
  $events=$this->db->fetchAllAssociative('SELECT payload FROM order_payment_inbox WHERE order_id=? ORDER BY aggregate_version',[$order['id']]);
  $order['payment_history']=array_map(static fn(array $event):array=>json_decode($event['payload'],true,512,JSON_THROW_ON_ERROR),$events);
  return new JsonResponse($order);
 }
}
