<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Commerce\Checkout;
use App\Commerce\Shipping\ShipmentTrackingProviderRegistry;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class OrderController {
 public function __construct(private Checkout $checkout,private Connection $db,private ShipmentTrackingProviderRegistry $trackingProviders){}
 private function owner(TokenUser $u):string{return hash('sha256',$u->issuer."\n".$u->subject);}
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/orders/admin/campaigns/{id}/analytics',methods:['GET'])]
 public function campaignAnalytics(string $id,\App\Commerce\CampaignAnalytics $analytics):JsonResponse{
  $headers=['Cache-Control'=>'private, no-store'];
  try{return new JsonResponse($analytics->read($id),200,$headers);}
  catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid campaign ID'],400,$headers);}
  catch(\Doctrine\DBAL\Exception){return new JsonResponse(['error'=>'Campaign analytics unavailable'],503,$headers);}
 }
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/orders/admin/campaigns/{id}/performance', methods: ['GET'])]
 public function campaignPerformance(string $id, Request $request, \App\Commerce\CampaignAnalytics $analytics): JsonResponse
 {
    $headers = ['Cache-Control' => 'private, no-store'];
    try {
        return new JsonResponse($analytics->performance($id, $request->query->getInt('days', 30)), 200, $headers);
    } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException) {
        return new JsonResponse(['error' => 'Invalid campaign performance criteria'], 400, $headers);
    } catch (\Doctrine\DBAL\Exception) {
        return new JsonResponse(['error' => 'Campaign performance unavailable'], 503, $headers);
    }
 }
 #[Route('/orders/quote',methods:['POST'])]
 public function quote(Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  $headers=['Cache-Control'=>'private, no-store'];
  try{return new JsonResponse($this->checkout->quote($this->owner($u),$r->toArray()),200,$headers);}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){if($e->getMessage()==='Insufficient stock')return new JsonResponse(['error'=>'Insufficient stock','code'=>'INSUFFICIENT_STOCK'],409,$headers);return new JsonResponse(['error'=>'Cart or coupon is not eligible'],400,$headers);}
  catch(\RuntimeException|\Doctrine\DBAL\Exception){return new JsonResponse(['error'=>'Pricing temporarily unavailable'],503,$headers);}
 }
 #[Route('/orders/{id}',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['PUT'])]
 public function create(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  try {
   return new JsonResponse($this->checkout->create($id,$this->owner($u),$r->toArray(),$u->email));
  } catch (\Symfony\Component\HttpFoundation\Exception\JsonException) {
   return new JsonResponse(['error'=>'Invalid checkout request'],400);
  } catch (\InvalidArgumentException $e) {
   $message=$e->getMessage();
   if($message==='Insufficient stock')return new JsonResponse(['error'=>'Insufficient stock','code'=>'INSUFFICIENT_STOCK'],409,['Cache-Control'=>'no-store']);
   $safe=['Billing policy does not cover this order','Invoice tax rounding requires manual review','Invalid billing address','Invalid invoice gross amount','Order ID conflict','Invalid cart','Invalid shipping address','Invalid cart line','Mixed currencies are not supported','Bundle unavailable','Expanded cart exceeds reservation limits'];
   return new JsonResponse(['error'=>in_array($message,$safe,true)?$message:'Invalid checkout request'],400);
  } catch (\RuntimeException|\Doctrine\DBAL\Exception) {
   return new JsonResponse(['error'=>'Checkout temporarily unavailable'],503,['Cache-Control'=>'no-store']);
  }
 }
 #[Route('/orders/{id}',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['GET'])]
 public function read(string $id,#[CurrentUser] TokenUser $u):JsonResponse{$row=$this->checkout->read($id,$this->owner($u));return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);}
 #[Route('/orders/{id}/return-eligibility', requirements: ['id' => '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'], methods: ['GET'])]
 public function returnEligibility(string $id, #[CurrentUser] TokenUser $user): JsonResponse
 {
  $row = $this->db->fetchAssociative(
   'SELECT status, shipment_status, delivered_at, items FROM shop_orders WHERE id = ? AND owner_hash = ?',
   [strtolower($id), $this->owner($user)],
  );
  $headers = ['Cache-Control' => 'private, no-store'];
  if ($row === false) {
   return new JsonResponse(['error' => 'Order not found'], 404, $headers);
  }

  $items = json_decode($row['items'], true, 512, JSON_THROW_ON_ERROR);
  $lines = array_map(static fn (array $item): array => ['id' => $item['id'], 'quantity' => $item['quantity']], $items);

  return new JsonResponse([
   'eligible' => $row['status'] === 'paid' && $row['shipment_status'] === 'delivered' && $row['delivered_at'] !== null,
   'lines' => $lines,
  ], 200, $headers);
 }
 #[Route('/orders/{id}/checkout',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['POST'])]
 public function pay(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  try{$data=$r->toArray();if(!is_string($data['choice']??null)||!in_array($data['choice'],['approve','decline'],true)||($data['provider']??'fake')!=='fake')return new JsonResponse(['error'=>'Invalid simulation choice or provider'],400);$row=$this->checkout->advance($id,$this->owner($u),$data['choice']);return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid checkout request or conflicting attempt'],400);}catch(\RuntimeException $e){return new JsonResponse(['error'=>'Checkout interrupted. Retry this order.'],503);}
 }
 #[Route('/orders/{id}/payment/{action}',requirements:['id'=>'[0-9a-fA-F-]{36}','action'=>'start|refresh'],methods:['POST'])]
 public function mixedPayment(string $id,string $action,#[CurrentUser] TokenUser $u):JsonResponse{
  $headers=['Cache-Control'=>'private, no-store'];
  if(getenv('ORDER_MIXED_PAYMENT_ENABLED')!=='1'||(getenv('ORDER_REAL_STRIPE_ENABLED')!=='1'&&getenv('ORDER_REAL_PAYPAL_ENABLED')!=='1'))return new JsonResponse(['error'=>'Mixed payments unavailable'],503,$headers);
  try{
   $row=$this->checkout->advanceMixed($id,$this->owner($u),$action==='start');
   return $row?new JsonResponse($row,200,$headers):new JsonResponse(['error'=>'Order not found'],404,$headers);
  }catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid payment request'],400,$headers);}
  catch(\DomainException){return new JsonResponse(['error'=>'Payment requires review or cannot proceed'],409,$headers);}
  catch(\RuntimeException|\Doctrine\DBAL\Exception){return new JsonResponse(['error'=>'Payment interrupted; retry the same order'],503,$headers);}
 }
 #[Route('/orders',methods:['GET'])]
 public function list(#[CurrentUser] TokenUser $u):JsonResponse{return new JsonResponse(['items'=>$this->db->fetchAllAssociative('SELECT id,status,cents,currency,created_at FROM shop_orders WHERE owner_hash=? ORDER BY created_at DESC LIMIT 100',[$this->owner($u)])]);}
 #[Route('/orders/admin',methods:['GET'],priority:10)]
 public function admin(Request $request):JsonResponse{
  $q=$request->query;
  $page=$q->getInt('page',1);$limit=$q->getInt('limit',100);
  $term=trim((string)$q->get('q',''));$status=$q->get('status');$currency=$q->get('currency');
  if($page<1||$limit<1||$limit>100||$page>intdiv(10000,$limit)||strlen($term)>36)return new JsonResponse(['error'=>'Invalid pagination or search'],400);
  if($status!==null&&!preg_match('/^[a-z_]{1,32}$/D',$status))return new JsonResponse(['error'=>'Invalid status'],400);
  if($currency!==null&&!in_array($currency,['EUR','USD','GBP'],true))return new JsonResponse(['error'=>'Invalid currency'],400);
  $sort=$q->get('sort','created_desc');
  $order=match($sort){'created_desc'=>'created_at DESC,id DESC','created'=>'created_at ASC,id ASC','status'=>'status ASC,id ASC','status_desc'=>'status DESC,id DESC','amount'=>$currency?'cents ASC,id ASC':null,'amount_desc'=>$currency?'cents DESC,id DESC':null,default=>null};
  if($order===null)return new JsonResponse(['error'=>'Invalid sort or missing currency'],400);
  $conditions=[];$params=[];
  if($status!==null){$conditions[]='status=?';$params[]=$status;}
  if($currency!==null){$conditions[]='currency=?';$params[]=$currency;}
  if($term!==''){
   if(!preg_match('/^[a-fA-F0-9-]+$/D',$term))return new JsonResponse(['error'=>'Search requires an order ID or ID prefix'],400);
   $conditions[]='id LIKE ?';$params[]=strtolower($term).'%';
  }
  $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
  $items=$this->db->fetchAllAssociative('SELECT id,status,cents,currency,created_at,shipping FROM shop_orders'.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
  foreach($items as &$item){$shipping=json_decode($item['shipping'],true,512,JSON_THROW_ON_ERROR);$item['customer_name']=is_string($shipping['name']??null)?$shipping['name']:null;unset($item['shipping']);}unset($item);
  $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM shop_orders'.$where,$params);
  return new JsonResponse(['items'=>$items,'total'=>$total,'page'=>$page,'limit'=>$limit],200,['Cache-Control'=>'private, no-store']);
 }
 #[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_PLATFORM_ADMIN')]
 #[Route('/orders/admin/references',methods:['GET'],priority:30)]
 public function references(Request $request):JsonResponse{
  $ids=explode(',',(string)$request->query->get('ids',''));
  $headers=['Cache-Control'=>'private, no-store'];
  if(count($ids)>100||array_filter($ids,static fn($id)=>!Uuid::isValid($id)))return new JsonResponse(['error'=>'Invalid reference IDs'],400,$headers);
  $ids=array_values(array_unique(array_map('strtolower',$ids)));
  $rows=$this->db->fetchAllAssociative("SELECT id,shipping,owner_hash FROM shop_orders WHERE id IN (".implode(',',array_fill(0,count($ids),'?')).")",$ids);
  $items=array_map(static function(array $row):array{
   $shipping=json_decode($row['shipping'],true,512,JSON_THROW_ON_ERROR);
   return ['id'=>$row['id'],'owner_hash'=>$row['owner_hash'],'customer_name'=>is_string($shipping['name']??null)?$shipping['name']:null];
  },$rows);
  return new JsonResponse(['items'=>$items],200,$headers);
 }
 #[Route('/orders/admin/{id}',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['GET'],priority:10)]
 public function adminDetail(string $id):JsonResponse {
  if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid order ID'],400);
  $order=$this->db->fetchAssociative('SELECT id,status,cents,currency,items,shipping,payment_choice,last_error,shipment_status,carrier,tracking_number,shipped_at,delivered_at,created_at FROM shop_orders WHERE id=?',[strtolower($id)]);
  if(!$order)return new JsonResponse(['error'=>'Order not found'],404);
  $order['items']=json_decode($order['items'],true,512,JSON_THROW_ON_ERROR);
  $order['shipping']=json_decode($order['shipping'],true,512,JSON_THROW_ON_ERROR);
  $order['tracking_url']=$this->trackingProviders->trackingUrl($order['carrier'],$order['tracking_number']);
  $order['steps']=$this->db->fetchAllAssociative('SELECT product_id,quantity,status FROM order_steps WHERE order_id=? ORDER BY product_id',[$order['id']]);
  $order['coupon']=$this->db->fetchAssociative('SELECT code,discount_cents FROM order_coupon_claims WHERE order_id=?',[$order['id']])?:null;
  $events=$this->db->fetchAllAssociative('SELECT payload FROM order_payment_inbox WHERE order_id=? ORDER BY aggregate_version',[$order['id']]);
  $order['payment_history']=array_map(static fn(array $event):array=>json_decode($event['payload'],true,512,JSON_THROW_ON_ERROR),$events);
  $order['status_history']=$this->db->fetchAllAssociative('SELECT from_status,to_status,actor_type,actor_id,reason,created_at FROM order_status_history WHERE order_id=? ORDER BY id DESC',[$order['id']]);
  $order['shipment_history']=$this->db->fetchAllAssociative('SELECT from_status,to_status,carrier,tracking_number,actor_id,created_at FROM order_shipment_history WHERE order_id=? ORDER BY id DESC',[$order['id']]);
  $shipmentEvents=$this->db->fetchAllAssociative('SELECT id,source,external_event_id,event_type,occurred_at,received_at,payload,processing_status,processed_at,processing_error FROM order_shipment_events WHERE order_id=? ORDER BY received_at DESC,id DESC',[$order['id']]);
  $order['shipment_events']=array_map(static function(array $event):array{
   $event['payload']=json_decode($event['payload'],true,512,JSON_THROW_ON_ERROR);
   return $event;
  },$shipmentEvents);
  return new JsonResponse($order);
 }

 #[Route('/orders/admin/{id}/shipment',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['POST'],priority:20)]
 public function adminShipment(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  try{
   $data=$r->toArray();
   $state=$data['status']??null;$carrier=$data['carrier']??null;$tracking=$data['tracking_number']??null;
   if(!is_string($state)||($carrier!==null&&!is_string($carrier))||($tracking!==null&&!is_string($tracking)))return new JsonResponse(['error'=>'Invalid shipment request'],400);
   $row=$this->checkout->adminUpdateShipment($id,$u->subject,$state,$carrier,$tracking);
   return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);
  }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid shipment request'],400);}
  catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
  catch(\RuntimeException){return new JsonResponse(['error'=>'Shipment update is running or unavailable; retry shortly'],409);}
  catch(\Doctrine\DBAL\Exception){return new JsonResponse(['error'=>'Order storage unavailable'],503);}
 }
 #[Route('/orders/admin/{id}/cancel',requirements:['id'=>'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'],methods:['POST'],priority:20)]
 public function adminCancel(string $id,Request $r,#[CurrentUser] TokenUser $u):JsonResponse{
  try{
   $data=$r->toArray();$reason=$data['reason']??null;
   if(!is_string($reason))return new JsonResponse(['error'=>'Cancellation reason is required'],400);
   $row=$this->checkout->adminCancel($id,$u->subject,$reason);
   return $row?new JsonResponse($row):new JsonResponse(['error'=>'Order not found'],404);
  }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid cancellation request'],400);}
  catch(\DomainException $e){return new JsonResponse(['error'=>$e->getMessage()],409);}
  catch(\RuntimeException){return new JsonResponse(['error'=>'Checkout is running or could not be locked; retry shortly'],409);}
  catch(\Doctrine\DBAL\Exception){return new JsonResponse(['error'=>'Order storage unavailable'],503);}
 }
}
