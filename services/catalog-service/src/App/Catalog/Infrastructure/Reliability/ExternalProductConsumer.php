<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Reliability;
use App\Shared\Contract\Enterprise\ProductImportRequested;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\{Money,Sku,ProductDescription};
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'integration_imports')]
final readonly class ExternalProductConsumer
{
    public function __construct(private Connection $db,private ProductRepositoryInterface $products){}
    public function __invoke(ProductImportRequested $event):void
    {
        if(!Uuid::isValid($event->eventId)||!Uuid::isValid($event->connectionId)||!preg_match('/^[a-f0-9]{32}$/D',$event->externalId))throw new UnrecoverableMessageHandlingException('Invalid external identity');
        try {
            $sku=new Sku($event->sku);
            $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:integration:'.$event->connectionId.':'.$event->externalId)->toString();
            $product=Product::create($id,$event->name,new Money($event->cents,$event->currency),false);
            $product->changeDetails($sku,new ProductDescription($event->description));
        } catch(\InvalidArgumentException $e) {$this->reject($event,'invalid_product');return;}
        $fingerprint=hash('sha256',json_encode([$event->connectionId,$event->externalId,$event->name,$event->sku,$event->description,$event->cents,$event->currency],JSON_THROW_ON_ERROR));
        try {
            $this->db->transactional(function()use($event,$sku,$id,$product,$fingerprint):void{
                $prior=$this->db->fetchAssociative('SELECT connection_id,external_id FROM catalog_import_results WHERE request_id=? FOR UPDATE',[$event->eventId]);
                if($prior){
                    if($prior['connection_id']!==$event->connectionId||$prior['external_id']!==$event->externalId)throw new UnrecoverableMessageHandlingException('Conflicting request identity');
                    return;
                }
                try{
                    $this->db->insert('catalog_external_products',['connection_id'=>$event->connectionId,'external_id'=>$event->externalId,'product_id'=>$id,'event_id'=>$event->eventId,'fingerprint'=>$fingerprint,'sku'=>$sku->value]);
                }catch(UniqueConstraintViolationException){
                    $existing=$this->db->fetchAssociative('SELECT fingerprint FROM catalog_external_products WHERE connection_id=? AND external_id=? FOR UPDATE',[$event->connectionId,$event->externalId]);
                    if($existing&&hash_equals($existing['fingerprint'],$fingerprint)){$this->record($event,'imported',$id,null);return;}
                    throw new \DomainException('identity_or_sku_conflict');
                }
                if($this->db->fetchOne('SELECT id FROM catalog_products WHERE sku=? LIMIT 1',[$sku->value]))throw new \DomainException('sku_conflict');
                $this->products->store($product);
                $this->record($event,'imported',$id,null);
            });
        }catch(\DomainException $e){
            if(!in_array($e->getMessage(),['identity_or_sku_conflict','sku_conflict'],true))throw $e;
            $this->reject($event,$e->getMessage());
        }
    }
    private function reject(ProductImportRequested $event,string $reason):void
    {
        $this->db->transactional(fn()=> $this->record($event,'rejected',null,$reason));
    }
    private function record(ProductImportRequested $event,string $status,?string $id,?string $reason):void
    {
        $this->db->executeStatement('INSERT INTO catalog_import_results (request_id,connection_id,external_id,status,product_id,reason,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE request_id=request_id',[$event->eventId,$event->connectionId,$event->externalId,$status,$id,$reason]);
    }
}
