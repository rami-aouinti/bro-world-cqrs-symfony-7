<?php
declare(strict_types=1);
namespace App\Commerce;
use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class Checkout {
 public function __construct(private Connection $db,private Http $http,private Coupons $coupons,private OrderPaymentGateway $payments,private Billing\AutomaticInvoiceSnapshot $invoiceSnapshots,private CheckoutRiskGateway $risk,private OrderExternalPayment $external){}
 public function create(string $id,string $owner,array $data,?string $verifiedEmail=null):array {
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid order ID');
  $expected=$data['expected_price']??null;
  if($expected!==null&&(!is_array($expected)||!is_int($expected['cents']??null)||$expected['cents']<0||!is_string($expected['currency']??null)))throw new \InvalidArgumentException('Invalid expected price');
  $giftCode=$data['gift_card_code']??'';
  $provider=$data['payment_provider']??null;
  $mixed=in_array($provider,['stripe','paypal'],true)&&getenv('ORDER_REAL_'.strtoupper($provider).'_ENABLED')==='1'&&getenv('ORDER_MIXED_PAYMENT_ENABLED')==='1'&&false /* activation gate: mixed saga not yet released */;
  if(!is_string($giftCode)||($giftCode!==''&&getenv('GIFT_CARD_FULL_SETTLEMENT_ENABLED')!=='1'&&!$mixed))throw new \InvalidArgumentException('Gift card settlement unavailable');
  $items=$data['items']??null;$shipping=$data['shipping']??null;
  if(!is_array($items)||count($items)<1||count($items)>10||!is_array($shipping))throw new \InvalidArgumentException('Invalid cart');
  $clean=[];foreach(['name','address','city','postalCode','country'] as $k){$v=$shipping[$k]??null;if(!is_string($v)||trim($v)===''||mb_strlen($v)>200)throw new \InvalidArgumentException('Invalid shipping address');$clean[$k]=trim($v);}
  $quantities=$this->quantities($items);
  $billing=$data['billing']??null;
  if($billing!==null&&!is_array($billing))throw new \InvalidArgumentException('Invalid billing address');
  $coupon=Coupons::code($data['coupon']??'');ksort($quantities);$hash=hash('sha256',json_encode($billing!==null?[$quantities,$clean,$coupon,$billing]:($coupon===''?[$quantities,$clean]:[$quantities,$clean,$coupon]),JSON_THROW_ON_ERROR));
  if($giftCode!=='')$hash=hash('sha256',$hash.':gift:'.hash('sha256',$giftCode));
  if($mixed)$hash=hash('sha256',$hash.':'.$provider.'-mixed');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['checkout:'.$id]))throw new \RuntimeException('Checkout busy');
  try {
   $old=$this->db->fetchAssociative('SELECT owner_hash,request_hash FROM shop_orders WHERE id=?',[$id]);
   if($old){if($old['owner_hash']!==$owner||$old['request_hash']!==$hash)throw new \InvalidArgumentException('Order ID conflict');return $this->read($id,$owner);}
   [$lines,$total,$currency,$stock,$campaigns]=$this->price($quantities,$coupon,$owner);
   $this->db->transactional(function()use($id,$owner,$hash,$total,$currency,$lines,$clean,$stock,$coupon,$billing,$verifiedEmail,$campaigns,$giftCode,$mixed,$provider,$expected){
    $campaign=(new CampaignRedemptions($this->db))->choose($campaigns,$owner);
    $discount=$this->coupons->claim($coupon,$id,$owner,$currency,$lines,$total);$total-=$discount+($campaign['discount_cents']??0);
    PriceBreakdown::assertExpected($expected,$total,$currency);
    $snapshot=$this->invoiceSnapshots->enabled()&&$billing!==null?$this->invoiceSnapshots->build($id,$owner,$currency,$lines,$total,$billing):null;
    if($snapshot!==null&&$verifiedEmail!==null&&strlen($verifiedEmail)<=254&&filter_var($verifiedEmail,FILTER_VALIDATE_EMAIL))$snapshot['verified_email']=$verifiedEmail;
    $this->db->insert('shop_orders',['id'=>$id,'owner_hash'=>$owner,'request_hash'=>$hash,'status'=>'pending','cents'=>$total,'currency'=>$currency,'items'=>json_encode($lines,JSON_THROW_ON_ERROR),'shipping'=>json_encode($clean,JSON_THROW_ON_ERROR),'invoice_snapshot'=>$snapshot===null?null:json_encode($snapshot,JSON_THROW_ON_ERROR),'created_at'=>gmdate('Y-m-d H:i:s')]);
    if($giftCode!==''){
     if($total<1)throw new \InvalidArgumentException('Gift card settlement unavailable');
     try{$gift=(new GiftCardReservation($this->db))->reserve($id,$owner,$giftCode,$total,$currency);}
     catch(\DomainException){throw new \InvalidArgumentException('Gift card unavailable');}
     if($gift['reserved_cents']!==$total){
      if(!$mixed||$total-$gift['reserved_cents']<50)throw new \InvalidArgumentException('Mixed payment unavailable');
      (new OrderTenderLedger($this->db))->recordMixed($id,$total,$gift['reserved_cents'],$currency,$provider);
     }else{
      if(getenv('GIFT_CARD_FULL_SETTLEMENT_ENABLED')!=='1')throw new \InvalidArgumentException('Gift-only settlement unavailable');
      (new OrderTenderLedger($this->db))->recordGiftOnly($id,$total,$currency);
     }
    }
    if($campaign!==null)$this->db->insert('order_campaign_claims',['order_id'=>$id,'campaign_id'=>$campaign['campaign_id'],'campaign_version'=>$campaign['campaign_version'],'campaign_name'=>$campaign['campaign_name'],'owner_hash'=>$owner,'discount_cents'=>$campaign['discount_cents']]);
    foreach($stock as $productId=>$quantity)$this->db->insert('order_steps',['order_id'=>$id,'product_id'=>$productId,'reservation_id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'order:'.$id.':'.$productId)->toString(),'quantity'=>$quantity,'status'=>'new']);
    $this->db->insert('order_status_history',['order_id'=>$id,'from_status'=>null,'to_status'=>'pending','actor_type'=>'system','actor_id'=>null,'reason'=>'Order created','created_at'=>gmdate('Y-m-d H:i:s')]);
   });
   return $this->read($id,$owner);
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['checkout:'.$id]);}
 }
 private function quantities(mixed $items):array {
  if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>10)throw new \InvalidArgumentException('Invalid cart');
  $quantities=[];foreach($items as $item){$p=$item['id']??'';$q=$item['quantity']??null;if(!is_string($p)||!Uuid::isValid($p)||!is_int($q)||$q<1||$q>99||isset($quantities[$p]))throw new \InvalidArgumentException('Invalid cart line');$quantities[$p]=$q;}
  ksort($quantities);return $quantities;
 }
 private function price(array $quantities,string $coupon,string $owner):array {
   $lines=[];$total=0;$currency=null;$stock=[];
   $batch=null;
   if(getenv('ORDER_BATCH_PRICING_ENABLED')==='1'){
    $ids=array_map('strtolower',array_keys($quantities));
    if(count(array_unique($ids))!==count($ids))throw new \InvalidArgumentException('Duplicate product ID');
    $response=$this->http->call('http://catalog-service:8080/api/catalog/public/products/checkout-pricing','POST',['ids'=>$ids]);
    if(!is_array($response['items']??null)||!array_is_list($response['items'])||count($response['items'])!==count($ids))throw new \RuntimeException('Incomplete catalog pricing response');
    $batch=[];
    foreach($response['items'] as $product){
     if(!is_array($product)||!is_string($product['id']??null)||!in_array($product['id'],$ids,true)||isset($batch[$product['id']])||!is_string($product['name']??null)||!is_string($product['currency']??null)||!isset($product['cents'])||!is_numeric($product['cents'])||!is_array($product['price_tiers']??null)||!is_array($product['categories']??null)||!array_key_exists('bundle',$product)||!array_key_exists('brand_details',$product))throw new \RuntimeException('Invalid catalog pricing response');
     $batch[$product['id']]=$product;
    }
   }
   foreach($quantities as $p=>$q){
    $product=$batch===null?$this->http->call('http://catalog-service:8080/api/catalog/public/products/'.$p):$batch[strtolower($p)];$c=(int)$product['cents'];$cur=$product['currency'];
    if($c<1||($currency!==null&&$currency!==$cur))throw new \InvalidArgumentException('Mixed currencies are not supported');
    $price=PriceBreakdown::line($product,$q);$c=$price['cents'];
    $currency=$cur;$total+=$c*$q;$line=['id'=>$p,'name'=>$product['name'],'quantity'=>$q]+$price;
    $line['brand_id'] = $product['brand_details']['id'] ?? null;
    $line['category_ids'] = array_values(array_filter(array_column($product['categories'] ?? [], 'id'), 'is_string'));
    $bundle=$product['bundle']??null;
    if($bundle!==null){
     if(($bundle['configuration_available']??false)!==true||count($bundle['components']??[])<2||count($bundle['components'])>10)throw new \InvalidArgumentException('Bundle unavailable');
     $line['components']=$bundle['components'];
     foreach($bundle['components'] as $component){
      $child=$component['id']??null;$units=$component['quantity']??null;
      if(!is_string($child)||!Uuid::isValid($child)||!is_int($units)||$units<1||$units>10)throw new \RuntimeException('Invalid catalog bundle definition');
      $stock[$child]=($stock[$child]??0)+$units*$q;
     }
    }else{$stock[$p]=($stock[$p]??0)+$q;}
    $lines[]=$line;
   }
   if(count($stock)>30||max($stock)>9900)throw new \InvalidArgumentException('Expanded cart exceeds reservation limits');
   ksort($stock);
   // Authoritative stock preflight; final reservation still guards concurrent purchases.
   $required=[];
   foreach($stock as $productId=>$quantity){
    $key=strtolower($productId);$required[$key]=($required[$key]??0)+$quantity;
   }
   $response=$this->http->call('http://inventory-service:8080/api/inventory/integrations/checkout-availability','POST',['ids'=>array_keys($required)],$this->http->machineToken());
   $states=$response['items']??null;
   if(!is_array($states)||!array_is_list($states)||count($states)!==count($required))throw new \RuntimeException('Inventory availability unavailable');
   $seen=[];$insufficient=false;
   foreach($states as $state){
    if(!is_array($state)||!is_string($state['id']??null)||!isset($required[$state['id']])||isset($seen[$state['id']])||!is_int($state['available']??null)||!is_bool($state['closed']??null))throw new \RuntimeException('Invalid inventory availability response');
    $seen[$state['id']]=true;
    if($state['closed']||$state['available']<$required[$state['id']])$insufficient=true;
   }
   if($insufficient)throw new \InvalidArgumentException('Insufficient stock');
   $campaigns=[];
   // Explicit opt-in at deployment; never silently change pricing if the service fails.
   if($coupon===''&&getenv('ORDER_CAMPAIGN_PRICING_ENABLED')==='1'){
    $rules=$this->http->call('http://marketing-service:8080/api/marketing/public/campaigns?mode=pricing');
    if(!is_array($rules['items']??null))throw new \RuntimeException('Campaign pricing unavailable');
    $hasPaidOrder=null;
    foreach($rules['items'] as $rule){
     if(is_array($rule)&&in_array($rule['customer_segment']??'all',['new','returning'],true)){
      $hasPaidOrder=(bool)$this->db->fetchOne("SELECT 1 FROM shop_orders WHERE owner_hash=? AND status='paid' LIMIT 1",[$owner]);
      break;
     }
    }
    $campaigns=CampaignDiscount::candidates($rules['items'],$lines,$currency,$total,gmdate('Y-m-d\TH:i:s\Z'),$hasPaidOrder);
   }
  return [$lines,$total,$currency,$stock,$campaigns];
 }
 public function quote(string $owner,array $data):array {
  $coupon=Coupons::code($data['coupon']??'');
  [$lines,$subtotal,$currency,$stock,$campaigns]=$this->price($this->quantities($data['items']??null),$coupon,$owner);
  $campaign=(new CampaignRedemptions($this->db))->choose($campaigns,$owner,false);
  $discount=$this->coupons->preview($coupon,$owner,$currency,$lines,$subtotal);
  $pricing=$campaign===null?($coupon===''?null:['coupon'=>$coupon,'discount_cents'=>$discount]):array_intersect_key($campaign,array_flip(['campaign_id','campaign_version','campaign_name','discount_cents','eligible_product_ids']));
  $gross=$subtotal-($pricing['discount_cents']??0);
  $result=['items'=>$lines,'currency'=>$currency,'subtotal_cents'=>$subtotal,'cents'=>$gross,'pricing'=>$pricing,'quoted_at'=>gmdate('Y-m-d\TH:i:s\Z'),'price_breakdown'=>PriceBreakdown::summarize($lines,$gross)];
  $code=$data['gift_card_code']??'';
  if($code!==''){
   if(getenv('GIFT_CARD_QUOTE_ENABLED')!=='1'||!is_string($code))throw new \InvalidArgumentException('Gift card quote unavailable');
   $credit=(new GiftCardReservation($this->db))->preview($code,$gross,$currency);
   $result['gift_card']=['applied_cents'=>$credit,'currency'=>$currency,'payable_cents'=>$gross-$credit,'settlement_available'=>getenv('GIFT_CARD_FULL_SETTLEMENT_ENABLED')==='1'&&$credit===$gross];
  }
  return $result;
 }
 public function read(string $id,string $owner):array {
  $row=$this->db->fetchAssociative('SELECT id,status,cents,currency,items,shipping,payment_choice,last_error,created_at FROM shop_orders WHERE id=? AND owner_hash=?',[$id,$owner]);
  if(!$row)return [];
  // One bounded lookup for optional order benefits; preserve coupon precedence.
  $benefits=$this->db->fetchAssociative(
   'SELECT c.code AS coupon,c.discount_cents AS coupon_discount,
           m.campaign_id,m.campaign_version,m.campaign_name,m.discount_cents AS campaign_discount,
           g.reserved_cents,g.currency AS gift_currency,g.status AS gift_status
    FROM shop_orders o
    LEFT JOIN order_coupon_claims c ON c.order_id=o.id
    LEFT JOIN order_campaign_claims m ON m.order_id=o.id
    LEFT JOIN gift_card_reservations g ON g.order_id=o.id
    WHERE o.id=? AND o.owner_hash=?',[$id,$owner]);
  $row['pricing']=null;
  if($benefits && $benefits['coupon']!==null)$row['pricing']=['coupon'=>$benefits['coupon'],'discount_cents'=>$benefits['coupon_discount']];
  elseif($benefits && $benefits['campaign_id']!==null)$row['pricing']=['campaign_id'=>$benefits['campaign_id'],'campaign_version'=>$benefits['campaign_version'],'campaign_name'=>$benefits['campaign_name'],'discount_cents'=>$benefits['campaign_discount']];
  $gift=$benefits && $benefits['reserved_cents']!==null?['reserved_cents'=>$benefits['reserved_cents'],'currency'=>$benefits['gift_currency'],'status'=>$benefits['gift_status']]:null;
  if($gift)$row['gift_card']=['applied_cents'=>(int)$gift['reserved_cents'],'currency'=>$gift['currency'],'status'=>$gift['status'],'payable_cents'=>(int)$row['cents']-(int)$gift['reserved_cents']];
  $row['items']=json_decode($row['items'],true,512,JSON_THROW_ON_ERROR);$row['shipping']=json_decode($row['shipping'],true,512,JSON_THROW_ON_ERROR);$row['price_breakdown']=PriceBreakdown::summarize($row['items'],(int)$row['cents']);return $row;
 }
 public function advance(string $id,string $owner,string $choice):array {
  if(!Uuid::isValid($id)||!in_array($choice,['approve','decline'],true))throw new \InvalidArgumentException('Invalid simulation choice');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',['checkout:'.$id]))throw new \RuntimeException('Checkout already running; retry');
  try {
   $order=$this->db->fetchAssociative('SELECT * FROM shop_orders WHERE id=? AND owner_hash=?',[$id,$owner]);if(!$order)return [];
   if(in_array($order['status'],['paid','cancelled'],true))return $this->read($id,$owner);
   $gift=$this->db->fetchAssociative('SELECT reserved_cents,currency,status FROM gift_card_reservations WHERE order_id=?',[$id]);
   if($gift&&(int)$gift['reserved_cents']<(int)$order['cents'])throw new \InvalidArgumentException('Use real payment checkout');
   if($gift&&($gift['status']!=='reserved'||(int)$gift['reserved_cents']!==(int)$order['cents']||$gift['currency']!==$order['currency']))throw new \RuntimeException('Gift card reservation inconsistent');
   if($order['payment_choice']!==null&&$order['payment_choice']!==$choice)throw new \InvalidArgumentException('Payment attempt already chosen');
   // Retries with the same payment choice do not need another write.
   if($order['payment_choice']===null)$this->db->update('shop_orders',['payment_choice'=>$choice],['id'=>$id]);
   $token=$this->http->machineToken();
   if($order['status']==='compensating')return $this->release($id,$owner,$token);
   if($order['status']!=='authorized'){
    // Do not reevaluate after reservation began: authorization may already have succeeded on a retry.
    if($this->risk->enabled() && $order['status']==='pending' && !(int)$this->db->fetchOne("SELECT 1 FROM order_steps WHERE order_id=? AND status<>'new' LIMIT 1",[$id])){
     $risk=$this->risk->assess($id,(int)$order['cents'],$order['currency'],$token);
     if($risk==='manual_review')throw new \RuntimeException('Checkout requires manual review');
     if($risk==='rejected'){$this->status($id,'compensating','Checkout declined');return $this->release($id,$owner,$token);}
    }
    foreach($this->db->fetchAllAssociative('SELECT * FROM order_steps WHERE order_id=? ORDER BY product_id',[$id]) as $s){if($s['status']==='reserved')continue;
     try{$this->http->call($this->url($s),'PUT',['quantity'=>(int)$s['quantity']],$token);$this->step($s,'reserved');}
     catch(\RuntimeException $e){if($e->getMessage()==='Dependency HTTP 409'){$this->status($id,'compensating','Insufficient stock');return $this->release($id,$owner,$token);}throw $e;}
    }
    $this->status($id,'reserved');
    $decision=$gift?($choice==='approve'?'authorized':'declined'):$this->payments->authorize($id,$owner,(int)$order['cents'],$order['currency'],$choice,$token);
    if($decision==='declined'){$this->status($id,'compensating','Payment declined');return $this->release($id,$owner,$token);}
    $this->status($id,'authorized');
   }
   foreach($this->db->fetchAllAssociative('SELECT * FROM order_steps WHERE order_id=?',[$id]) as $s){if($s['status']==='confirmed')continue;$this->http->call($this->url($s).'/confirm','POST',null,$token);$this->step($s,'confirmed');}
   if(!$gift)$this->payments->capture($id,(int)$order['cents'],$token);
   $this->status($id,'paid');return $this->read($id,$owner);
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['checkout:'.$id]);}
 }
 /**
  * Internal mixed checkout saga. Keep public creation disabled until recovery/refunds
  * and inventory reservation lifetime are validated end-to-end.
  */
 public function advanceMixed(string $id,string $owner,bool $start):array{
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid order ID');
  $id=strtolower($id);
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',['checkout:'.$id]))throw new \RuntimeException('Checkout already running; retry');
  try{
   $order=$this->db->fetchAssociative('SELECT * FROM shop_orders WHERE id=? AND owner_hash=?',[$id,$owner]);
   if(!$order)return [];
   $tender=$this->db->fetchAssociative('SELECT * FROM order_tender_allocations WHERE order_id=?',[$id]);
   if(!$tender||!in_array($tender['provider'],['stripe','paypal'],true)||(int)$tender['external_cents']<50||$tender['currency']!==$order['currency']||(int)$tender['gross_cents']!==(int)$order['cents'])throw new \DomainException('Mixed tender required');
   if(in_array($order['status'],['paid','cancelled'],true))return $this->read($id,$owner);
   if(getenv('ORDER_REAL_'.strtoupper($tender['provider']).'_ENABLED')!=='1'||getenv('ORDER_MIXED_PAYMENT_ENABLED')!=='1')throw new \DomainException('Mixed payment unavailable');
   $token=$this->http->machineToken();
   if($order['status']==='compensating')return $this->release($id,$owner,$token);
   if(!in_array($order['status'],['pending','reserved','authorized'],true))throw new \DomainException('Unexpected checkout state');
   if($order['status']==='pending'){
    if(!$start)throw new \DomainException('Start checkout first');
    if($this->risk->enabled()&&!(int)$this->db->fetchOne("SELECT 1 FROM order_steps WHERE order_id=? AND status<>'new' LIMIT 1",[$id])){
     $risk=$this->risk->assess($id,(int)$order['cents'],$order['currency'],$token);
     if($risk==='manual_review')throw new \RuntimeException('Checkout requires manual review');
     if($risk==='rejected'){$this->status($id,'compensating','Checkout declined');return $this->release($id,$owner,$token);}
    }
    foreach($this->db->fetchAllAssociative('SELECT * FROM order_steps WHERE order_id=? ORDER BY product_id',[$id]) as $s){
     if($s['status']==='reserved')continue;
     if($s['status']!=='new')throw new \DomainException('Unexpected stock state');
     try{$this->http->call($this->url($s),'PUT',['quantity'=>(int)$s['quantity']],$token);$this->step($s,'reserved');}
     catch(\RuntimeException $e){if($e->getMessage()==='Dependency HTTP 409'){$this->status($id,'compensating','Insufficient stock');return $this->release($id,$owner,$token);}throw $e;}
    }
    $this->status($id,'reserved');
    $order['status']='reserved';
   }
   if($order['status']==='reserved'){
    if($start){
     $session=$this->external->start($id,$owner);
     if(isset($session['url']))return $this->read($id,$owner)+['external_payment'=>$session];
    }
    $verified=$this->external->verify($id,$owner);
    if($verified['status']==='expired'){$this->status($id,'compensating','External payment expired');return $this->release($id,$owner,$token);}
    if($verified['status']!=='captured')return $this->read($id,$owner)+['external_payment'=>$verified];
    OrderTenderAllocation::assertSettled(['gross_cents'=>(int)$tender['gross_cents'],'gift_cents'=>(int)$tender['gift_cents'],'currency'=>$tender['currency'],'provider'=>$tender['provider']],(int)$tender['gift_cents'],$verified['captured_cents'],$verified['currency'],$verified['provider']);
    $this->status($id,'authorized');
   }
   // A captured payment is never released by the unpaid compensation path.
   // Inventory confirmation retries reuse the original reservation identifiers.
   foreach($this->db->fetchAllAssociative('SELECT * FROM order_steps WHERE order_id=? ORDER BY product_id',[$id]) as $s){
    if($s['status']==='confirmed')continue;
    if($s['status']!=='reserved')throw new \DomainException('Stock requires manual review');
    $this->http->call($this->url($s).'/confirm','POST',null,$token);$this->step($s,'confirmed');
   }
   $this->status($id,'paid');
   return $this->read($id,$owner);
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['checkout:'.$id]);}
 }
 private function release(string $id,string $owner,string $token):array{
  foreach($this->db->fetchAllAssociative("SELECT * FROM order_steps WHERE order_id=? AND status='reserved'",[$id]) as $s){$this->http->call($this->url($s).'/release','POST',null,$token);$this->step($s,'released');}
  $this->db->transactional(function()use($id){$this->coupons->release($id);(new CampaignRedemptions($this->db))->release($id);(new GiftCardReservation($this->db))->release($id);(new OrderTenderLedger($this->db))->finalize($id,'released');$from=$this->db->fetchOne('SELECT status FROM shop_orders WHERE id=? FOR UPDATE',[$id]);$this->db->update('shop_orders',['status'=>'cancelled'],['id'=>$id]);if($from!==false&&$from!=='cancelled')$this->db->insert('order_status_history',['order_id'=>$id,'from_status'=>$from,'to_status'=>'cancelled','actor_type'=>'system','actor_id'=>null,'reason'=>'Checkout compensation completed','created_at'=>gmdate('Y-m-d H:i:s')]);});return $this->read($id,$owner);
 }
 private function url(array $s):string{return 'http://inventory-service:8080/api/inventory/products/'.$s['product_id'].'/reservations/'.$s['reservation_id'];}
 private function step(array $s,string $status):void{$this->db->update('order_steps',['status'=>$status],['order_id'=>$s['order_id'],'product_id'=>$s['product_id']]);}
 private function status(string $id,string $status,?string $error=null):void{
  $this->db->transactional(function()use($id,$status,$error):void{
   $from=$this->db->fetchOne('SELECT status FROM shop_orders WHERE id=? FOR UPDATE',[$id]);
   if($from===false||$from===$status)return;
   $this->db->update('shop_orders',['status'=>$status,'last_error'=>$error],['id'=>$id]);
   if($status==='paid'&&$from!=='paid'){
    (new GiftCardReservation($this->db))->confirm($id);
    (new OrderTenderLedger($this->db))->finalize($id,'settled');
    $order=$this->db->fetchAssociative('SELECT shipping,invoice_snapshot,items,cents,currency,owner_hash,created_at FROM shop_orders WHERE id=?',[$id]);
    if(!$order)throw new \RuntimeException('Paid order disappeared before publishing its integration event');
    $shipping=json_decode((string)$order['shipping'],true,32,JSON_THROW_ON_ERROR);
    $paidAt=gmdate('Y-m-d H:i:s.u');
    $eventId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$id.':paid')->toString();
    $this->db->executeStatement(
     "INSERT INTO order_integration_outbox(event_id,event_type,payload,created_at) VALUES(?,'order.paid.v1',?,?) ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)",
     [$eventId,json_encode(['order_id'=>$id,'shipping_address'=>$shipping,'paid_at'=>(new \DateTimeImmutable($paidAt,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP')],JSON_THROW_ON_ERROR),$paidAt]
    );
    if($order['invoice_snapshot']!==null){
     $invoiceEventId=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$id.':ready-for-invoicing')->toString();
     $this->db->executeStatement('INSERT INTO order_integration_outbox(event_id,event_type,payload,created_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)',[$invoiceEventId,\App\Shared\Contract\Billing\OrderReadyForInvoicing::ROUTING_KEY,json_encode(['order_id'=>$id,'snapshot'=>json_decode($order['invoice_snapshot'],true,32,JSON_THROW_ON_ERROR)],JSON_THROW_ON_ERROR),$paidAt]);
    }
    $this->db->insert('order_integration_outbox',[
     'event_id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$id.':loyalty-linked')->toString(),
     'event_type'=>\App\Shared\Contract\Commerce\OrderLoyaltyLinked::ROUTING_KEY,
     'created_at'=>$paidAt,
     'payload'=>json_encode(['order_id'=>$id,'owner_hash'=>$order['owner_hash'],'currency'=>$order['currency']],JSON_THROW_ON_ERROR),
    ]);
    $this->db->insert('order_integration_outbox',[
     'event_id'=>Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$id.':customer-purchase')->toString(),
     'event_type'=>\App\Shared\Contract\Commerce\CustomerPurchaseRecorded::ROUTING_KEY,
     'created_at'=>$paidAt,
     'payload'=>json_encode(['order_id'=>$id,'owner_hash'=>$order['owner_hash'],'currency'=>$order['currency'],'amount_minor'=>(int)$order['cents'],'created_at'=>$order['created_at'],'paid_at'=>$paidAt,'items'=>array_map(static fn(array $line):array=>['id'=>$line['id'],'quantity'=>(int)$line['quantity']],json_decode($order['items'],true,32,JSON_THROW_ON_ERROR))],JSON_THROW_ON_ERROR),
    ]);
    $country = strtoupper((string) ($shipping['country'] ?? ''));
    $lines = array_map(static fn (array $line): array => [
     'productId' => (string) $line['id'], 'units' => (int) $line['quantity'],
     'brandId' => $line['brand_id'] ?? null, 'categoryIds' => $line['category_ids'] ?? [],
     'pricing' => ['baseMinor'=>(int)($line['base_cents']??$line['cents'])*(int)$line['quantity'],'chargedMinor'=>(int)$line['cents']*(int)$line['quantity'],'promotionId'=>$line['promotion']['id']??null],
    ], json_decode((string) $order['items'], true, 32, JSON_THROW_ON_ERROR));
    $this->db->insert('order_integration_outbox', [
     'event_id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'bro-world:order:'.$id.':reporting-paid')->toString(),
     'event_type' => CommerceReported::ORDER,
     'created_at' => $paidAt,
     'payload' => json_encode([
      'id' => $id,
      'occurred_at' => $paidAt,
      'currency' => $order['currency'],
      'amount_minor' => (int) $order['cents'],
      'country' => preg_match('/^[A-Z]{2}$/D', $country) === 1 ? $country : null,
      'lines' => $lines,
     ], JSON_THROW_ON_ERROR),
    ]);
   }
   $this->db->insert('order_status_history',['order_id'=>$id,'from_status'=>$from,'to_status'=>$status,'actor_type'=>'system','actor_id'=>null,'reason'=>$error??'Checkout workflow','created_at'=>gmdate('Y-m-d H:i:s')]);
  });
 }

 public function adminUpdateShipment(string $id,string $actorId,string $state,?string $carrier,?string $tracking):array{
  if(!Uuid::isValid($id)||trim($actorId)===''||mb_strlen($actorId)>128)throw new \InvalidArgumentException('Invalid administrator');
  if(!in_array($state,['preparing','shipped','delivered'],true))throw new \InvalidArgumentException('Invalid shipment state');
  $carrier=$carrier===null?null:trim($carrier);$tracking=$tracking===null?null:trim($tracking);
  if($carrier!==null&&($carrier===''||mb_strlen($carrier)>80))throw new \InvalidArgumentException('Invalid carrier');
  if($tracking!==null&&($tracking===''||mb_strlen($tracking)>120))throw new \InvalidArgumentException('Invalid tracking number');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',['shipment:'.$id]))throw new \RuntimeException('Shipment update already running');
  try{
   return $this->db->transactional(function()use($id,$actorId,$state,$carrier,$tracking):array{
    $order=$this->db->fetchAssociative('SELECT id,status,shipment_status,carrier,tracking_number,shipped_at,delivered_at FROM shop_orders WHERE id=? FOR UPDATE',[$id]);
    if(!$order)return [];
    if($order['status']!=='paid')throw new \DomainException('Only paid orders can enter fulfillment');
    $current=$order['shipment_status'];
    $allowed=['preparing'=>[null,'preparing'],'shipped'=>['preparing','shipped'],'delivered'=>['shipped','delivered']];
    if(!in_array($current,$allowed[$state],true))throw new \DomainException('Invalid shipment transition; refresh the order');

    $nextCarrier=$carrier??$order['carrier'];
    $nextTracking=$tracking??$order['tracking_number'];
    if($state==='shipped'&&(!$nextCarrier||!$nextTracking))throw new \InvalidArgumentException('Carrier and tracking number are required before shipment');

    // Once handed to the carrier, tracking data is immutable; repeated requests are idempotent.
    if($current==='shipped'||$current==='delivered'){
     if($state===$current&&$nextCarrier===$order['carrier']&&$nextTracking===$order['tracking_number']){
      return ['status'=>$current,'carrier'=>$order['carrier'],'tracking_number'=>$order['tracking_number'],'shipped_at'=>$order['shipped_at'],'delivered_at'=>$order['delivered_at']];
     }
     if($current==='shipped'&&($nextCarrier!==$order['carrier']||$nextTracking!==$order['tracking_number']))throw new \DomainException('Carrier and tracking data cannot be changed after shipment');
     if($current==='delivered')throw new \DomainException('Delivered shipment data is immutable');
    }

    $metadataChanged=$nextCarrier!==$order['carrier']||$nextTracking!==$order['tracking_number'];
    if($current===$state&&!$metadataChanged){
     return ['status'=>$current,'carrier'=>$order['carrier'],'tracking_number'=>$order['tracking_number'],'shipped_at'=>$order['shipped_at'],'delivered_at'=>$order['delivered_at']];
    }

    $now=gmdate('Y-m-d H:i:s');
    $fields=['shipment_status'=>$state,'carrier'=>$nextCarrier,'tracking_number'=>$nextTracking];
    if($state==='shipped')$fields['shipped_at']=$now;
    if($state==='delivered')$fields['delivered_at']=$now;
    $this->db->update('shop_orders',$fields,['id'=>$id]);
    $this->db->insert('order_shipment_history',['order_id'=>$id,'from_status'=>$current,'to_status'=>$state,'carrier'=>$nextCarrier,'tracking_number'=>$nextTracking,'actor_id'=>$actorId,'created_at'=>$now]);

    // Persist the accepted transition as an immutable event in the same transaction.
    $eventPayload=['status'=>$state,'carrier'=>$nextCarrier,'tracking_number'=>$nextTracking];
    $eventJson=json_encode($eventPayload,JSON_THROW_ON_ERROR);
    $this->db->insert('order_shipment_events',[
     'id'=>Uuid::uuid4()->toString(),
     'order_id'=>$id,
     'source'=>'admin',
     'external_event_id'=>null,
     'event_type'=>'shipment.status',
     'occurred_at'=>$now,
     'received_at'=>$now,
     'payload_hash'=>hash('sha256',$eventJson),
     'payload'=>$eventJson,
     'processing_status'=>'applied',
     'processed_at'=>$now,
     'processing_error'=>null,
    ]);
    return ['status'=>$state,'carrier'=>$nextCarrier,'tracking_number'=>$nextTracking,'shipped_at'=>$fields['shipped_at']??$order['shipped_at'],'delivered_at'=>$fields['delivered_at']??$order['delivered_at']];
   });
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['shipment:'.$id]);}
 }

 public function adminCancel(string $id,string $actorId,string $reason):array{
  if(!Uuid::isValid($id)||trim($actorId)===''||mb_strlen($actorId)>128)throw new \InvalidArgumentException('Invalid administrator');
  $reason=trim($reason);
  if(mb_strlen($reason)<5||mb_strlen($reason)>255)throw new \InvalidArgumentException('A cancellation reason of 5 to 255 characters is required');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',['checkout:'.$id]))throw new \RuntimeException('Checkout already running; retry');
  try{
   $order=$this->db->fetchAssociative('SELECT id,status,owner_hash FROM shop_orders WHERE id=?',[$id]);
   if(!$order)return [];
   if($order['status']==='cancelled')return $this->read($id,$order['owner_hash']);
   if($order['status']!=='pending')throw new \DomainException('Only pending orders can be cancelled by an administrator');
   $active=(int)$this->db->fetchOne("SELECT COUNT(*) FROM order_steps WHERE order_id=? AND status<>'new'",[$id]);
   if($active>0)throw new \DomainException('Stock reservation has started; manual cancellation is blocked');
   $this->db->transactional(function()use($id,$actorId,$reason):void{
    $current=$this->db->fetchOne('SELECT status FROM shop_orders WHERE id=? FOR UPDATE',[$id]);
    if($current!=='pending')throw new \DomainException('Order status changed; reload before retrying');
    $this->coupons->release($id);(new CampaignRedemptions($this->db))->release($id);(new GiftCardReservation($this->db))->release($id);(new OrderTenderLedger($this->db))->finalize($id,'released');
    $this->db->update('shop_orders',['status'=>'cancelled','last_error'=>null],['id'=>$id]);
    $this->db->insert('order_status_history',['order_id'=>$id,'from_status'=>'pending','to_status'=>'cancelled','actor_type'=>'admin','actor_id'=>$actorId,'reason'=>$reason,'created_at'=>gmdate('Y-m-d H:i:s')]);
   });
   return $this->read($id,$order['owner_hash']);
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['checkout:'.$id]);}
 }
}
