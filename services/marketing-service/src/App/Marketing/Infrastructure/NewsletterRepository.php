<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\NewsletterConsent;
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
            if($row['id']===$id){$this->event($id,'requested',$now);return;}
            if($row['status']!=='unsubscribed')return;
            $this->db->update('newsletter_subscriptions',['status'=>'pending','locale'=>$data['locale'],'consent_version'=>NewsletterConsent::VERSION,'requested_at'=>$now,'confirmed_at'=>null,'unsubscribed_at'=>null],['id'=>$row['id']]);
            $this->event($row['id'],'requested',$now);
        });
    }
    public function unsubscribe(string $email):void {
        $email=NewsletterConsent::email($email);
        $this->db->transactional(function()use($email):void{
            $row=$this->db->fetchAssociative('SELECT * FROM newsletter_subscriptions WHERE email=? FOR UPDATE',[$email]);
            if(!$row||$row['status']==='unsubscribed')return;
            $now=gmdate('Y-m-d H:i:s');
            $this->db->update('newsletter_subscriptions',['status'=>'unsubscribed','unsubscribed_at'=>$now],['id'=>$row['id']]);
            $this->event($row['id'],'unsubscribed',$now,$row['consent_version']);
        });
    }
    private function event(string $id,string $type,string $now,string $version=NewsletterConsent::VERSION):void{
        $this->db->insert('newsletter_consent_events',['subscription_id'=>$id,'event_type'=>$type,'consent_version'=>$version,'occurred_at'=>$now]);
    }
    public function summary():array {
        $counts=['pending'=>0,'confirmed'=>0,'unsubscribed'=>0];
        foreach($this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM newsletter_subscriptions GROUP BY status') as $row)if(isset($counts[$row['status']]))$counts[$row['status']]=(int)$row['total'];
        return $counts;
    }
}
