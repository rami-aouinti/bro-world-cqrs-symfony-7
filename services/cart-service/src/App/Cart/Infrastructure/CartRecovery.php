<?php
declare(strict_types=1);
namespace App\Cart\Infrastructure;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class CartRecovery {
 public function __construct(private Connection $db){}
 public static function enabled():bool{return getenv('CART_RECOVERY_ENABLED')==='1';}
 public static function delay():int{$n=filter_var(getenv('CART_RECOVERY_DELAY_MINUTES')?:'1440',FILTER_VALIDATE_INT);if($n===false||$n<60||$n>10080)throw new \RuntimeException('Invalid recovery delay');return $n;}
 public function consent(string $owner):array{
  $r=$this->db->fetchAssociative('SELECT enabled,changed_at FROM cart_recovery_consents WHERE owner_hash=?',[$owner]);
  return ['enabled'=>(bool)($r['enabled']??false),'changed_at'=>$r['changed_at']??null];
 }
 public function setConsent(string $owner,?string $email,array $data):array{
  $enabled=$data['enabled']??null;$locale=$data['locale']??'en';
  if(!is_bool($enabled)||!in_array($locale,['en','fr','de','ar'],true)||($enabled&&(!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)))throw new \InvalidArgumentException('Verified email and explicit consent required');
  $this->db->transactional(function()use($owner,$email,$locale,$enabled):void{
   $this->db->executeStatement('INSERT INTO cart_recovery_consents(owner_hash,email,locale,enabled,generation,changed_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE email=VALUES(email),locale=VALUES(locale),enabled=VALUES(enabled),generation=VALUES(generation),changed_at=VALUES(changed_at)',[$owner,$enabled?$email:null,$locale,(int)$enabled,Uuid::uuid4()->toString()]);
   $this->db->executeStatement("UPDATE cart_recovery_deliveries SET status='cancelled' WHERE owner_hash=? AND status IN ('prepared','queued','unknown')",[$owner]);
  });
  return $this->consent($owner);
 }
 public function eligible(string $id,string $recipient):bool{
  if(!self::enabled())return false;
  return (bool)$this->db->fetchOne("SELECT 1 FROM cart_recovery_deliveries d JOIN cart_recovery_consents c ON c.owner_hash=d.owner_hash JOIN customer_cart_snapshots s ON s.owner_hash=d.owner_hash WHERE d.id=? AND d.status IN ('prepared','queued','unknown') AND c.enabled=1 AND c.email=? AND c.generation=d.generation AND s.version=d.cart_version AND s.item_count>0 AND s.updated_at<=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL ? MINUTE) AND NOT EXISTS (SELECT 1 FROM customer_purchases p WHERE p.owner_hash=d.owner_hash AND p.paid_at>=s.updated_at)",[$id,$recipient,self::delay()]);
 }
 public function stats():array{return ['enabled'=>self::enabled(),'delay_minutes'=>self::delay(),'consents'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM cart_recovery_consents WHERE enabled=1'),'deliveries'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM cart_recovery_deliveries GROUP BY status')];}
 public function prepare():void{
  $rows=$this->db->fetchAllAssociative("SELECT s.owner_hash,s.version,c.generation FROM customer_cart_snapshots s JOIN cart_recovery_consents c ON c.owner_hash=s.owner_hash WHERE c.enabled=1 AND c.email IS NOT NULL AND s.item_count>0 AND s.updated_at<=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL ? MINUTE) AND c.changed_at<=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL ? MINUTE) AND NOT EXISTS (SELECT 1 FROM customer_purchases p WHERE p.owner_hash=s.owner_hash AND p.paid_at>=s.updated_at) AND NOT EXISTS (SELECT 1 FROM cart_recovery_deliveries d WHERE d.owner_hash=s.owner_hash AND d.cart_version=s.version) AND NOT EXISTS (SELECT 1 FROM cart_recovery_deliveries d WHERE d.owner_hash=s.owner_hash AND d.created_at>DATE_SUB(UTC_TIMESTAMP(6),INTERVAL 7 DAY)) ORDER BY s.updated_at LIMIT 20",[self::delay(),self::delay()]);
  foreach($rows as $r)$this->db->executeStatement("INSERT INTO cart_recovery_deliveries(id,owner_hash,cart_version,generation,status,next_attempt_at,created_at) VALUES(?,?,?,?,'prepared',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE id=id",[Uuid::uuid4()->toString(),$r['owner_hash'],$r['version'],$r['generation']]);
 }
 public function run():int{
  if(!self::enabled()||!$this->db->fetchOne("SELECT GET_LOCK('cart-recovery',0)"))return 0;
  try{
   $origin=rtrim((string)getenv('CART_RECOVERY_ORIGIN'),'/');
   if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$origin))throw new \RuntimeException('Recovery HTTPS origin required');
   // No consent means no new reminders. Existing due deliveries must still be reconciled.
   if($this->db->fetchOne('SELECT 1 FROM cart_recovery_consents WHERE enabled=1 LIMIT 1'))$this->prepare();
   $rows=$this->db->fetchAllAssociative("SELECT d.*,c.email,c.locale FROM cart_recovery_deliveries d JOIN cart_recovery_consents c ON c.owner_hash=d.owner_hash WHERE d.status IN ('prepared','queued','unknown') AND d.next_attempt_at<=UTC_TIMESTAMP(6) ORDER BY d.next_attempt_at LIMIT 20");
   if(!$rows)return 0;
   $token=self::token();
   foreach($rows as $r){
    $id=$r['id'];$url='http://notification-service:8080/api/notifications/'.$id;
    try{
     if($r['status']==='prepared'){
      if(!$this->eligible($id,(string)$r['email'])){$this->db->update('cart_recovery_deliveries',['status'=>'cancelled'],['id'=>$id,'status'=>'prepared']);continue;}
      [$subject,$body]=self::copy($r['locale'],$origin);
      $result=self::request($url,'PUT',['channel'=>'email','recipient'=>$r['email'],'subject'=>$subject,'body'=>$body,'cart_recovery_id'=>$id],$token);
     }else{$result=self::request($url,'GET',null,$token);}
     $status=match($result['status']??null){'sent'=>'sent','failed'=>'failed','queued','processing'=>'queued',default=>throw new \RuntimeException('Unknown status')};
     $this->db->update('cart_recovery_deliveries',['status'=>$status,'attempts'=>0,'next_attempt_at'=>gmdate('Y-m-d H:i:s',time()+60)],['id'=>$id,'status'=>$r['status']]);
    }catch(\Throwable){
     $attempt=(int)$r['attempts']+1;$status=$r['status']==='prepared'&&$attempt>=5?'unknown':$r['status'];
     $this->db->update('cart_recovery_deliveries',['status'=>$status,'attempts'=>$attempt,'next_attempt_at'=>gmdate('Y-m-d H:i:s',time()+min(3600,60*2**min(6,$attempt)))],['id'=>$id,'status'=>$r['status']]);
    }
   }
   return count($rows);
  }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('cart-recovery')");}
 }
 public static function copy(string $locale,string $origin):array{
  [$subject,$body,$opt]=match($locale){
   'de'=>['Ihr Warenkorb wartet auf Sie','Sie haben noch Artikel im Warenkorb.','Erinnerungen deaktivieren'],
   'fr'=>['Votre panier vous attend','Des articles sont encore dans votre panier.','Désactiver les rappels'],
   'ar'=>['سلة التسوق بانتظارك','لا تزال هناك منتجات في سلة التسوق.','إلغاء التذكيرات'],
   default=>['Your cart is waiting','You still have items in your shopping cart.','Turn off reminders'],
  };return [$subject,$body."\n\n".$origin.'/cart'."\n\n".$opt.': '.$origin.'/cart'];
 }
 private static function token():string{
  $c=curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');
  curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials','client_id'=>'platform-cli','client_secret'=>getenv('PLATFORM_CLI_SECRET')]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8]);
  try{$raw=curl_exec($c);$t=is_string($raw)?(json_decode($raw,true)['access_token']??null):null;if(!is_string($t))throw new \RuntimeException('Machine authentication unavailable');return $t;}finally{curl_close($c);}
 }
 private static function request(string $url,string $method,?array $body,string $token):array{
  $c=curl_init($url);$opts=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false];if($body!==null)$opts[CURLOPT_POSTFIELDS]=json_encode($body,JSON_THROW_ON_ERROR);curl_setopt_array($c,$opts);
  try{$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);if(!is_string($raw)||$status<200||$status>=300)throw new \RuntimeException('Notification unavailable');return json_decode($raw,true,32,JSON_THROW_ON_ERROR);}finally{curl_close($c);}
 }
}
