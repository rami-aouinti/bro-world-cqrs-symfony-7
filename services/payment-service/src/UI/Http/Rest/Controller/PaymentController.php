<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\PaymentStore;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Ramsey\Uuid\Uuid;
final readonly class PaymentController {
 public function __construct(private Connection $db,private PaymentStore $payments){}
 #[Route('/payments/{id}',methods:['GET'])]
 public function get(string $id,#[CurrentUser] TokenUser $user):JsonResponse {
  $row=$this->db->fetchAssociative('SELECT order_id,cents,currency,status FROM shop_payments WHERE order_id=? AND owner_hash=?',[$id,hash('sha256',$user->issuer."\n".$user->subject)]);
  return $row?new JsonResponse($row):new JsonResponse(['error'=>'Payment not found'],404);
 }
 #[Route('/payments/internal/{id}',methods:['PUT'])]
 public function pay(string $id,Request $request):JsonResponse {
  $secret=getenv('COMMERCE_INTERNAL_SECRET');
  if(!$secret||!hash_equals($secret,$request->headers->get('X-Commerce-Secret','')))return new JsonResponse(['error'=>'Forbidden'],403);
  $d=$request->toArray();
  if(!Uuid::isValid($id)||!is_int($d['cents']??null)||$d['cents']<1||!in_array($d['currency']??null,['USD','EUR','GBP'],true)||!is_string($d['owner_hash']??null)||!preg_match('/^[a-f0-9]{64}$/D',$d['owner_hash'])||!in_array($d['choice']??null,['approve','decline'],true))return new JsonResponse(['error'=>'Invalid payment'],400);
  $row=$this->payments->record($id,$d);
  if((int)$row['cents']!==$d['cents']||$row['currency']!==$d['currency']||$row['owner_hash']!==$d['owner_hash'])return new JsonResponse(['error'=>'Payment conflict'],409);
  return new JsonResponse(['status'=>$row['status'],'order_id'=>$id]);
 }
 #[Route('/payments/admin',methods:['GET'],priority:10)]
 public function list():JsonResponse{return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT order_id,cents,currency,status,created_at FROM shop_payments ORDER BY created_at DESC LIMIT 100')]);}
}
