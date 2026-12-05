<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\{NewsletterConsent,NewsletterToken};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;

final readonly class NewsletterRepository
{
    public function __construct(private Connection $db){}
    /** No active subscription can be created by this request. Confirmation delivery is a separate workflow. */
    public function subscribe(array $input):void {
        $data=NewsletterConsent::request($input);
        $this->db->transactional(function()use($data):void{
            $id=Uuid::uuid4()->toString();$now=gmdate('Y-m-d H:i:s');
            $created=$this->db->executeStatement("INSERT INTO newsletter_subscriptions(id,email,locale,status,consent_version,requested_at) VALUES(?,?,?,'pending',?,?) ON DUPLICATE KEY UPDATE id=id",[$id,$data['email'],$data['locale'],NewsletterConsent::VERSION,$now]);
            $row=$this->db->fetchAssociative('SELECT * FROM newsletter_subscriptions WHERE email=? FOR UPDATE',[$data['email']]);
            if(!$row)throw new \RuntimeException('Subscription unavailable');
            if($row['status']==='confirmed')return;
            if($row['id']!==$id&&$row['status']==='pending'&&$row['confirm_expires_at']!==null&&$row['confirm_expires_at']>$now)return;
            $nonce=bin2hex(random_bytes(32));
            $this->db->update('newsletter_subscriptions',['status'=>'pending','locale'=>$data['locale'],'consent_version'=>NewsletterConsent::VERSION,'requested_at'=>$now,'confirmed_at'=>null,'unsubscribed_at'=>null,'token_nonce'=>$nonce,'confirm_expires_at'=>gmdate('Y-m-d H:i:s',time()+86400)],['id'=>$row['id']]);
            $this->db->insert('newsletter_confirmation_outbox',['id'=>Uuid::uuid4()->toString(),'subscription_id'=>$row['id'],'nonce'=>$nonce,'created_at'=>$now]);
            $this->event($row['id'],'requested',$now);
        });
    }
    public function applyToken(string $token,string $purpose,string $secret):void {
        [$id,$nonce]=NewsletterToken::parse($token,$purpose,$secret);
        $this->db->transactional(function()use($id,$nonce,$purpose):void{
            $row=$this->db->fetchAssociative('SELECT * FROM newsletter_subscriptions WHERE id=? FOR UPDATE',[$id]);
            if(!$row||!hash_equals($row['token_nonce']??'',$nonce))throw new \InvalidArgumentException('Invalid newsletter token');
            $now=gmdate('Y-m-d H:i:s');
            if($purpose==='confirm'){
                if($row['status']==='confirmed')return;
                if($row['status']!=='pending'||$row['confirm_expires_at']===null||$row['confirm_expires_at']<=$now)throw new \InvalidArgumentException('Confirmation expired');
                $this->db->update('newsletter_subscriptions',['status'=>'confirmed','confirmed_at'=>$now],['id'=>$id]);
                $this->event($id,'confirmed',$now,$row['consent_version']);
            }else{
                if($row['status']==='unsubscribed')return;
                $this->db->update('newsletter_subscriptions',['status'=>'unsubscribed','unsubscribed_at'=>$now],['id'=>$id]);
                $this->event($id,'unsubscribed',$now,$row['consent_version']);
            }
        });
    }
    private function event(string $id,string $type,string $now,string $version=NewsletterConsent::VERSION):void{
        $this->db->insert('newsletter_consent_events',['subscription_id'=>$id,'event_type'=>$type,'consent_version'=>$version,'occurred_at'=>$now]);
    }
    public function page(int $page,string $status):array {
        if($page<1||$page>10000||!in_array($status,['','pending','confirmed','unsubscribed'],true))throw new \InvalidArgumentException('Invalid subscriber filter');
        $where=$status===''?'':' WHERE status=?';$params=$status===''?[]:[$status];
        return ['items'=>$this->db->fetchAllAssociative('SELECT id,email,locale,status,consent_version,requested_at,confirmed_at,unsubscribed_at FROM newsletter_subscriptions'.$where.' ORDER BY requested_at DESC,id LIMIT 50 OFFSET '.(($page-1)*50),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM newsletter_subscriptions'.$where,$params),'page'=>$page,'limit'=>50];
    }
    public function summary():array {
        $counts=['pending'=>0,'confirmed'=>0,'unsubscribed'=>0];
        foreach($this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM newsletter_subscriptions GROUP BY status') as $row)if(isset($counts[$row['status']]))$counts[$row['status']]=(int)$row['total'];
        return $counts;
    }
}
