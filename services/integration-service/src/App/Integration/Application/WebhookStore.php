<?php
declare(strict_types=1);
namespace App\Integration\Application;
use App\Integration\Infrastructure\Security\CredentialVault;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class WebhookStore
{
    public function __construct(private Connection $db,private CredentialVault $vault,private JobStore $jobs){}
    public function settings(string $id):array
    {
        if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM integration_connections WHERE id=?',[$id]))throw new \InvalidArgumentException('Connection not found');
        $row=$this->db->fetchAssociative('SELECT enabled,updated_at FROM integration_webhooks WHERE connection_id=?',[$id]);
        return ['configured'=>(bool)$row,'enabled'=>(bool)($row['enabled']??false),'updated_at'=>$row['updated_at']??null];
    }
    public function configure(string $id,bool $enabled,bool $rotate):array
    {
        return $this->db->transactional(function()use($id,$enabled,$rotate):array{
            $current=$this->settings($id);
            $this->db->fetchOne('SELECT id FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
            $current=$this->settings($id);
            $secret=null;
            if(!$current['configured']||$rotate){
                $secret=bin2hex(random_bytes(32));
                $cipher=$this->vault->encrypt(['secret'=>$secret],'webhook|'.$id);
                $this->db->executeStatement('INSERT INTO integration_webhooks (connection_id,secret_ciphertext,enabled,updated_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE secret_ciphertext=VALUES(secret_ciphertext),enabled=VALUES(enabled),updated_at=VALUES(updated_at)',[$id,$cipher,(int)$enabled]);
            }else{$this->db->executeStatement('UPDATE integration_webhooks SET enabled=?,updated_at=UTC_TIMESTAMP() WHERE connection_id=?',[(int)$enabled,$id]);}
            return $this->settings($id)+($secret===null?[]:['secret'=>$secret]);
        });
    }
    public function receive(string $id,string $timestamp,string $signature,string $body):array
    {
        if(!Uuid::isValid($id)||strlen($body)>65536)throw new \UnexpectedValueException('Invalid webhook');
        return $this->db->transactional(function()use($id,$timestamp,$signature,$body):array{
            $connection=$this->db->fetchAssociative('SELECT enabled FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
            $hook=$this->db->fetchAssociative('SELECT enabled,secret_ciphertext FROM integration_webhooks WHERE connection_id=? FOR UPDATE',[$id]);
            if(!$connection||!$connection['enabled']||!$hook||!$hook['enabled'])throw new \UnexpectedValueException('Invalid webhook');
            $secret=$this->vault->decrypt($hook['secret_ciphertext'],'webhook|'.$id)['secret'];
            if(!WebhookSignature::valid($secret,$timestamp,$signature,$body,time()))throw new \UnexpectedValueException('Invalid webhook');
            $data=json_decode($body,true,16,JSON_THROW_ON_ERROR);
            $event=$data['event_id']??null;
            if(!is_string($event)||!preg_match('/^[A-Za-z0-9._:-]{1,128}$/D',$event)||($data['type']??null)!=='catalog.changed')throw new \InvalidArgumentException('Unsupported event');
            $fingerprint=hash('sha256',$body);
            $old=$this->db->fetchAssociative('SELECT fingerprint,status,job_id FROM integration_webhook_receipts WHERE connection_id=? AND event_id=?',[$id,$event]);
            if($old){
                if(!hash_equals($old['fingerprint'],$fingerprint))throw new \DomainException('Event ID conflict');
                return ['status'=>$old['status'],'job_id'=>$old['job_id'],'duplicate'=>true];
            }
            $this->db->insert('integration_webhook_receipts',['connection_id'=>$id,'event_id'=>$event,'fingerprint'=>$fingerprint,'received_at'=>gmdate('Y-m-d H:i:s'),'status'=>'pending']);
            return ['status'=>'pending','job_id'=>null,'duplicate'=>false];
        });
    }
    public function tick():int
    {
        $ids=$this->db->fetchFirstColumn("SELECT DISTINCT connection_id FROM integration_webhook_receipts WHERE status='pending' ORDER BY connection_id LIMIT 20");
        $count=0;
        foreach($ids as $id){
            $count+=(int)$this->db->transactional(function()use($id):bool{
                $c=$this->db->fetchAssociative('SELECT enabled FROM integration_connections WHERE id=? FOR UPDATE',[$id]);
                $hook=$this->db->fetchAssociative('SELECT enabled FROM integration_webhooks WHERE connection_id=? FOR UPDATE',[$id]);
                if(!$c||!$c['enabled']||!$hook||!$hook['enabled'])return false;
                if($this->db->fetchOne("SELECT id FROM integration_jobs WHERE connection_id=? AND operation IN ('products.stage','products.delta') AND status IN ('queued','running') LIMIT 1",[$id]))return false;
                $receipt=$this->db->fetchAssociative("SELECT event_id FROM integration_webhook_receipts WHERE connection_id=? AND status='pending' ORDER BY received_at,event_id LIMIT 1 FOR UPDATE",[$id]);
                if(!$receipt)return false;
                $job=$this->jobs->enqueue($id,'products.stage','webhook:'.hash('sha256',$receipt['event_id']));
                $this->db->executeStatement("UPDATE integration_webhook_receipts SET status='queued',job_id=? WHERE connection_id=? AND status='pending'",[$job['id'],$id]);
                return true;
            });
        }
        return $count;
    }
    public function receipts(string $id,int $page):array
    {
        $this->settings($id);$offset=(max(1,min(100000,$page))-1)*50;
        return $this->db->fetchAllAssociative("SELECT event_id,received_at,job_id,status FROM integration_webhook_receipts WHERE connection_id=? ORDER BY received_at DESC,event_id DESC LIMIT 50 OFFSET $offset",[$id]);
    }
}
