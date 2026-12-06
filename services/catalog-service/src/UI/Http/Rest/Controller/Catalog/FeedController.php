<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Catalog\Domain\ValueObject\{Money,Sku,ProductDescription,ProductStatus};
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;

final readonly class FeedController
{
    public function __construct(private Connection $db,private ProductRepositoryInterface $products,private \App\Catalog\Infrastructure\Repository\TaxonomyStore $taxonomy) {}
    #[Route('/catalog/feeds/{source}/{externalId}', requirements:['source'=>'dummyjson|fakestore|platzi|dummyjson-expanded'], methods:['PUT'])]
    public function import(string $source,string $externalId,Request $request): JsonResponse
    {
        $p=$request->toArray();
        if (!ctype_digit($externalId)||strlen($externalId)>12||!is_int($p['id']??null)||(string)$p['id']!==$externalId||!is_string($p['title']??null)||!is_string($p['description']??null)||!is_numeric($p['price']??null)||!is_string($p['sku']??null)) { throw new \InvalidArgumentException('Invalid DummyJSON product'); }
        $id=Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:'.$source.':'.$externalId)->toString();
        $json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $hash=hash('sha256',$json);
        $result=$this->db->transactional(function () use ($id,$source,$externalId,$p,$json,$hash): string {
            // Reserve the external identity and serialize concurrent imports in this transaction.
            $this->db->executeStatement("INSERT INTO catalog_feed_products(product_id,source,external_id,payload,payload_hash,imported_at) VALUES(?,?,?,?,'',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE product_id=product_id",[$id,$source,$externalId,$json]);
            $previous=$this->db->fetchOne('SELECT payload_hash FROM catalog_feed_products WHERE product_id=? FOR UPDATE',[$id]);
            if ($previous===$hash) { return 'unchanged'; }
            $price=new Money((int)round((float)$p['price']*100), 'USD');
            $created=$previous==='';
            $product=$created?Product::create($id,$p['title'],$price,false):$this->products->get($id);
            if ($product->status()===ProductStatus::Archived) { return 'archived'; }
            $product->changePrice($price);
            $product->changeDetails(new Sku($p['sku']),new ProductDescription($p['description']));
            if ($created) { $product->publish(); }
            $this->products->store($product);
            if ($created) { $this->taxonomy->import($id,$p); }
            $this->db->executeStatement('UPDATE catalog_feed_products SET payload=?,payload_hash=?,imported_at=UTC_TIMESTAMP() WHERE product_id=?',[$json,$hash,$id]);
            return $created?'created':'updated';
        });
        return new JsonResponse(['id'=>$id,'result'=>$result]);
    }
    #[Route('/catalog/feeds/{source}/{externalId}', requirements:['source'=>'dummyjson|fakestore|platzi|dummyjson-expanded'], methods:['GET'])]
    public function raw(string $source,string $externalId): JsonResponse
    {
        $row=$this->db->fetchAssociative("SELECT product_id,payload,imported_at FROM catalog_feed_products WHERE source=? AND external_id=?",[$source,$externalId]);
        if ($row===false) { return new JsonResponse(['error'=>'Feed product not found'],404); }
        $row['payload']=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        return new JsonResponse($row);
    }
}
