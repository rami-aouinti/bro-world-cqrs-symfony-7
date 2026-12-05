<?php
declare(strict_types=1);
namespace App\Integration\Application;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ProductImportRequests
{
    public function __construct(private Connection $db){}
    public function request(string $jobId,string $externalId,array $data): array
    {
        if(!Uuid::isValid($jobId)||!preg_match('/^[a-f0-9]{32}$/D',$externalId))throw new \InvalidArgumentException('Invalid identifiers');
        $cents=$data['cents']??null;$currency=$data['currency']??null;$description=$data['description']??null;
        if(!is_int($cents)||$cents<=0||$cents>100000000000||!in_array($currency,['EUR','USD','GBP'],true)||!is_string($description)||trim($description)===''||strlen($description)>4000)throw new \InvalidArgumentException('Explicit price, currency and description required');
        return $this->db->transactional(function()use($jobId,$externalId,$cents,$currency,$description):array{
            $row=$this->db->fetchAssociative("SELECT j.connection_id,s.payload FROM integration_jobs j JOIN integration_staged_products s ON s.job_id=j.id JOIN integration_checkpoints k ON k.job_id=j.id WHERE j.id=? AND s.external_id=? AND j.operation IN ('products.stage','products.delta') AND j.status='succeeded' AND k.completed=1 FOR UPDATE",[$jobId,$externalId]);
            if(!$row)throw new \InvalidArgumentException('Completed staged product required');
            $this->db->fetchOne('SELECT id FROM integration_connections WHERE id=? FOR UPDATE',[$row['connection_id']]);
            $product=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
            $name=trim($product['name']??'');$sku=strtoupper(trim($product['sku']??''));
            if($name===''||strlen($name)>255||!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,63}$/D',$sku))throw new \InvalidArgumentException('Product name or SKU does not satisfy catalog constraints');
            $payload=['name'=>$name,'sku'=>$sku,'description'=>trim($description),'cents'=>$cents,'currency'=>$currency];
            $previous=$this->db->fetchAssociative('SELECT event_id,payload,published_at,result_status FROM integration_import_outbox WHERE connection_id=? AND external_id=?',[$row['connection_id'],$externalId]);
            if($previous){
                if(json_decode($previous['payload'],true,512,JSON_THROW_ON_ERROR)!=$payload)throw new \DomainException('Import already requested with different data');
                return ['event_id'=>$previous['event_id'],'status'=>$previous['result_status']??($previous['published_at']?'published':'queued')];
            }
            $event=Uuid::uuid4()->toString();
            $this->db->insert('integration_import_outbox',['event_id'=>$event,'connection_id'=>$row['connection_id'],'external_id'=>$externalId,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'created_at'=>gmdate('Y-m-d H:i:s')]);
            return ['event_id'=>$event,'status'=>'queued'];
        });
    }
}
