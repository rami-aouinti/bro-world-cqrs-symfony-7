<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Reliability;
use App\Shared\Contract\Enterprise\PriceChangeRequested;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\Money;
use App\Catalog\Domain\Exception\ProductStateConflict;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
#[AsMessageHandler(bus:'messenger.bus.event.async',fromTransport:'integration_imports')]
final readonly class ExternalPriceConsumer
{
    public function __construct(private Connection $db,private ProductRepositoryInterface $products){}
    public function __invoke(PriceChangeRequested $e):void
    {
        if(!Uuid::isValid($e->eventId)||!Uuid::isValid($e->productId)||!Uuid::isValid($e->connectionId)||!preg_match('/^[a-f0-9]{32}$/D',$e->externalId)||$e->expectedVersion<0||$e->expectedCents<1||$e->newCents<1||$e->newCents>100000000000||!in_array($e->currency,['EUR','USD','GBP'],true))throw new UnrecoverableMessageHandlingException('Invalid price event');
        $fingerprint=hash('sha256',json_encode(get_object_vars($e),JSON_THROW_ON_ERROR));
        $this->db->transactional(function()use($e,$fingerprint):void{
            $mapped=$this->db->fetchOne('SELECT product_id FROM catalog_external_products WHERE connection_id=? AND external_id=? FOR UPDATE',[$e->connectionId,$e->externalId]);
            $old=$this->db->fetchAssociative('SELECT fingerprint FROM catalog_price_results WHERE request_id=? FOR UPDATE',[$e->eventId]);
            if($old){if(!hash_equals($old['fingerprint'],$fingerprint))throw new UnrecoverableMessageHandlingException('Conflicting request fingerprint');return;}
            $status='rejected';$reason=null;$version=null;
            if($mapped!==$e->productId)$reason='identity_conflict';
            else{
                $product=$this->products->get($e->productId);$version=$product->getPlayhead();
                if($version!==$e->expectedVersion)$reason='version_conflict';
                elseif($product->price()->currency!==$e->currency)$reason='currency_conflict';
                elseif($product->price()->cents!==$e->expectedCents)$reason='price_conflict';
                else{
                    try{$product->changePrice(new Money($e->newCents,$e->currency));}
                    catch(\InvalidArgumentException|ProductStateConflict){$reason='product_state_conflict';}
                    if($reason===null){
                        $this->products->store($product);
                        $version=$product->getPlayhead();$status='applied';
                    }
                }
            }
            $this->db->insert('catalog_price_results',['request_id'=>$e->eventId,'product_id'=>$e->productId,'fingerprint'=>$fingerprint,'status'=>$status,'reason'=>$reason,'result_version'=>$version,'created_at'=>gmdate('Y-m-d H:i:s')]);
        });
    }
}
