<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\NewsletterToken;
use Doctrine\DBAL\Connection;

final readonly class NewsletterRelay {
 public function __construct(private Connection $db){}
 private function http(string $url,string $method,array $body,array $headers):array {
  $c=curl_init($url);curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false]);
  try{$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);if(!is_string($raw)||$status<200||$status>=300)throw new \RuntimeException('Notification handoff failed (HTTP '.$status.', curl '.curl_errno($c).')');return json_decode($raw,true,32,JSON_THROW_ON_ERROR);}finally{curl_close($c);}
 }
 public function run():int {
  if(getenv('MARKETING_NEWSLETTER_SIGNUP_ENABLED')!=='1')return 0;
  $secret=(string)getenv('MARKETING_NEWSLETTER_TOKEN_SECRET');$origin=rtrim((string)getenv('MARKETING_NEWSLETTER_ORIGIN'),'/');
  if(strlen($secret)<32||!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$origin))throw new \RuntimeException('Newsletter configuration missing');
  if(!$this->db->fetchOne("SELECT GET_LOCK('newsletter-confirmation-relay',0)"))return 0;
  try{
   $rows=$this->db->fetchAllAssociative("SELECT o.*,s.email,s.locale,s.status,s.token_nonce,s.confirm_expires_at FROM newsletter_confirmation_outbox o JOIN newsletter_subscriptions s ON s.id=o.subscription_id WHERE o.queued_at IS NULL ORDER BY o.created_at LIMIT 20");
   if(!$rows)return 0;
   $c=curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials','client_id'=>(getenv('MARKETING_NEWSLETTER_CLIENT_SECRET')?'newsletter-marketing':'platform-cli'),'client_secret'=>(getenv('MARKETING_NEWSLETTER_CLIENT_SECRET')?:getenv('PLATFORM_CLI_SECRET'))]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);try{$raw=curl_exec($c);$token=is_string($raw)?(json_decode($raw,true)['access_token']??null):null;}finally{curl_close($c);}if(!is_string($token))throw new \RuntimeException('Machine authentication unavailable');
   $n=0;foreach($rows as $row){
    if($row['status']==='pending'&&$row['token_nonce']===$row['nonce']&&$row['confirm_expires_at']>gmdate('Y-m-d H:i:s')){
     $confirm=NewsletterToken::issue($row['subscription_id'],$row['nonce'],'confirm',$secret);$unsubscribe=NewsletterToken::issue($row['subscription_id'],$row['nonce'],'unsubscribe',$secret);
     $links="\n".$origin.'/#newsletter-confirm='.$confirm."\n\n".$origin.'/#newsletter-unsubscribe='.$unsubscribe;
     [$subject,$body]=match($row['locale']){'de'=>['Newsletter bestätigen','Bitte bestätigen Sie Ihre Newsletter-Anmeldung. Abmeldung über den zweiten Link.'],'fr'=>['Confirmez votre inscription','Confirmez votre inscription à la newsletter. Le deuxième lien permet de vous désinscrire.'],'ar'=>['تأكيد الاشتراك','يرجى تأكيد الاشتراك. الرابط الثاني لإلغاء الاشتراك.'],default=>['Confirm your newsletter subscription','Please confirm your newsletter subscription. Use the second link to unsubscribe.']};
     $this->http('http://notification-service:8080/api/notifications/'.$row['id'],'PUT',['channel'=>'email','recipient'=>$row['email'],'subject'=>$subject,'body'=>$body.$links],['Content-Type: application/json','Authorization: Bearer '.$token]);
    }
    $this->db->update('newsletter_confirmation_outbox',['queued_at'=>gmdate('Y-m-d H:i:s')],['id'=>$row['id']]);$n++;
   }return $n;
  }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('newsletter-confirmation-relay')");}
 }
}
