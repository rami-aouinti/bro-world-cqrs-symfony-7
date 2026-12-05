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
        try{
            $sku=new Sku($event->sku);
            $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:integration:'.$event->connectionId.':'.$event->externalId)->toString();
            $product=Product::create($id,$event->name,new Money($event->cents,$event->currency),false);
            $product->changeDetails($sku,new ProductDescription($event->description));
        }catch(\InvalidArgumentException $e){throw new UnrecoverableMessageHandlingException('Invalid product import data',0,$e);}
        $fingerprint=hash('sha256',json_encode([$event->connectionId,$event->externalId,$event->name,$event->sku,$event->description,$event->cents,$event->currency],JSON_THROW_ON_ERROR));
        $this->db->transactional(function()use($event,$sku,$id,$product,$fingerprint):void{
            try{
                $this->db->insert('catalog_external_products',['connection_id'=>$event->connectionId,'external_id'=>$event->externalId,'product_id'=>$id,'event_id'=>$event->eventId,'fingerprint'=>$fingerprint,'sku'=>$sku->value]);
            }catch(UniqueConstraintViolationException){
                $existing=$this->db->fetchAssociative('SELECT fingerprint FROM catalog_external_products WHERE connection_id=? AND external_id=? FOR UPDATE',[$event->connectionId,$event->externalId]);
                if($existing&&hash_equals($existing['fingerprint'],$fingerprint))return;
                throw new UnrecoverableMessageHandlingException('External product identity or SKU conflict');
            }
            if($this->db->fetchOne('SELECT id FROM catalog_products WHERE sku=? LIMIT 1',[$sku->value]))throw new UnrecoverableMessageHandlingException('SKU already present in catalog projection');
            $this->products->store($product);
        });
    }
}
