<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class PriceSyncRequestStore
{
    public function __construct(private Connection $db,private SyncPolicyStore $policies){}
    public function request(string $connection,string $key,array $data):array
    {
        $external=$data['external_id']??null;$version=$data['expected_version']??null;
        $expected=$data['expected_cents']??null;$new=$data['new_cents']??null;$currency=$data['currency']??null;
        if(!Uuid::isValid($connection)||!preg_match('/^[A-Za-z0-9._:-]{1,128}$/D',$key)||!is_string($external)||!preg_match('/^[a-f0-9]{32}$/D',$external)||!is_int($version)||$version<0||$version>2147483646||!is_int($expected)||$expected<1||$expected>100000000000||!is_int($new)||$new<1||$new>100000000000||!in_array($currency,['EUR','USD','GBP'],true))throw new \InvalidArgumentException('Invalid price change request');
        return $this->db->transactional(function()use($connection,$key,$external,$version,$expected,$new,$currency):array{
            $row=$this->db->fetchAssociative('SELECT enabled FROM integration_connections WHERE id=? FOR UPDATE',[$connection]);
            if(!$row)throw new \InvalidArgumentException('Connection unavailable');
            $old=$this->db->fetchAssociative('SELECT * FROM integration_price_requests WHERE connection_id=? AND idempotency_key=?',[$connection,$key]);
            if($old){
                if($old['external_id']!==$external||(int)$old['expected_version']!==$version||(int)$old['expected_cents']!==$expected||(int)$old['new_cents']!==$new||$old['currency']!==$currency)throw new \DomainException('Idempotency key conflict');
                return ['event_id'=>$old['event_id'],'status'=>$old['result_status']??($old['published_at']?'published':'queued')];
            }
            if(!$row['enabled'])throw new \DomainException('Connection disabled');
            $policy=$this->policies->get($connection);
            if($policy['policy']['price']==='internal')throw new \DomainException('Price is owned internally');
            $product=$this->db->fetchOne("SELECT product_id FROM integration_import_outbox WHERE connection_id=? AND external_id=? AND result_status='imported'",[$connection,$external]);
            if(!$product)throw new \InvalidArgumentException('Confirmed product import required');
            $id=Uuid::uuid4()->toString();
            $this->db->insert('integration_price_requests',['event_id'=>$id,'connection_id'=>$connection,'external_id'=>$external,'product_id'=>$product,'idempotency_key'=>$key,'expected_version'=>$version,'expected_cents'=>$expected,'new_cents'=>$new,'currency'=>$currency,'policy_version'=>$policy['version'],'created_at'=>gmdate('Y-m-d H:i:s')]);
            return ['event_id'=>$id,'status'=>'queued'];
        });
    }
    public function list(int $page):array
    {
        $offset=(max(1,min(100000,$page))-1)*50;
        return $this->db->fetchAllAssociative("SELECT event_id,connection_id,external_id,product_id,expected_version,expected_cents,new_cents,currency,policy_version,created_at,published_at,confirmed_at,reason,result_version,COALESCE(result_status,IF(published_at IS NULL,'queued','published')) AS status FROM integration_price_requests ORDER BY created_at DESC,event_id DESC LIMIT 50 OFFSET $offset");
    }
}
