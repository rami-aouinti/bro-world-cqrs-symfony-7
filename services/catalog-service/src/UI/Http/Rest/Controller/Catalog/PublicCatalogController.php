<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Ramsey\Uuid\Uuid;
#[Route('/catalog/public/products')]
final readonly class PublicCatalogController
{
    private const SELECT='SELECT p.id,p.name,p.cents,p.currency,p.sku,p.description,f.payload FROM catalog_products p LEFT JOIN catalog_feed_products f ON f.product_id=p.id';
    public function __construct(private Connection $db,private \App\Catalog\Application\Variants\ManageVariants $variants,private \App\Catalog\Application\Content\ManageContent $content,private \App\Catalog\Application\Pricing\ManagePricing $pricing,private \App\Catalog\Infrastructure\ReadModel\ElasticProductIndex $index,private \Psr\Log\LoggerInterface $logger,private \App\Catalog\Application\Media\ManageMedia $media,private \App\Catalog\Application\Bundles\ManageBundles $bundles,private \App\Catalog\Application\Pricing\ManageTiers $tiers,private \App\Catalog\Infrastructure\ReadModel\PublicProductBatch $batch,private \App\Catalog\Infrastructure\ReadModel\SearchCandidateCache $searchCache, private \App\Catalog\Infrastructure\ReadModel\RelatedProductReadModel $relatedProducts) {}
    #[Route('', methods:['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page=max(1,min(500,$request->query->getInt('page',1)));
        $limit=max(1,min(50,$request->query->getInt('limit',12)));
        $q=mb_substr(trim($request->query->getString('q')),0,100);
        $category=mb_substr(trim($request->query->getString('category')),0,160);
        $brand=mb_substr(trim($request->query->getString('brand')),0,160);
        $where="p.status='published'";
        $params=[];
        $now=gmdate('Y-m-d H:i:s');
        $discount=$request->query->getInt('minDiscount',0);
        if($discount<0||$discount>99)throw new \InvalidArgumentException('Invalid minimum discount');
        if($request->query->getBoolean('sale')||$discount>0){
            $where.=" AND EXISTS (SELECT 1 FROM catalog_promotions promo WHERE promo.product_id=p.id AND promo.currency=p.currency AND promo.active=1 AND promo.starts_at<=? AND promo.ends_at>? AND ((promo.kind='fixed' AND promo.amount>0 AND promo.amount<p.cents AND promo.amount*100>=p.cents*?) OR (promo.kind='percent' AND promo.amount BETWEEN 1 AND 99 AND p.cents>1 AND FLOOR(p.cents*promo.amount/100)>=GREATEST(1,CEIL(p.cents*?/100)))))";
            $params=[$now,$now,$discount,$discount];
        }
        $engine='mysql';$truncated=false;$rank=[];$searchParams=[];
        if($q!=='') {
            $literal="(p.name LIKE ? ESCAPE '!' OR p.sku LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!' OR EXISTS (SELECT 1 FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=p.id AND b.active=1 AND b.name LIKE ? ESCAPE '!'))";
            $searchParams=array_fill(0,4,'%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%');
            try {
                $candidates=$this->searchCache->remember('search',$q,fn()=>$this->index->publicCandidates($q));
                $rank=array_values(array_filter($candidates['ids'],static fn($id)=>is_string($id)&&Uuid::isValid($id)));
                $truncated=$candidates['truncated'];$engine='hybrid';
            } catch (\Exception $e) { $this->logger->warning('Public search fallback',['exception'=>$e::class]); }
            if($rank){$literal='('.$literal.' OR p.id IN ('.implode(',',array_fill(0,count($rank),'?')).'))';$searchParams=array_merge($searchParams,$rank);}
            $where.=' AND '.$literal;$params=array_merge($params,$searchParams);
        }
        $min=$request->query->has('minCents')?$request->query->getInt('minCents'):null;
        $max=$request->query->has('maxCents')?$request->query->getInt('maxCents'):null;
        $currency=$request->query->getString('currency');$sort=$request->query->getString('sort','relevance');
        $option=$request->query->getString('option');
        if($currency!==''&&!in_array($currency,['EUR','USD','GBP'],true))throw new \InvalidArgumentException('Invalid currency');
        if(!in_array($sort,['relevance','name','price_asc','price_desc'],true))throw new \InvalidArgumentException('Invalid sort');
        if(in_array($sort,['price_asc','price_desc'],true)&&$currency==='')throw new \InvalidArgumentException('Currency required for base price sort');
        if(($min!==null||$max!==null)&&($currency===''||($min!==null&&$min<0)||($max!==null&&$max<0)||($min!==null&&$max!==null&&$min>$max)))throw new \InvalidArgumentException('Invalid base price range');
        if($currency!==''){$where.=' AND p.currency=?';$params[]=$currency;}
        if($min!==null){$where.=' AND p.cents>=?';$params[]=$min;}
        if($max!==null){$where.=' AND p.cents<=?';$params[]=$max;}
        if($option!==''){if(!Uuid::isValid($option))throw new \InvalidArgumentException('Invalid option');$where.=' AND EXISTS (SELECT 1 FROM catalog_product_attribute_options a WHERE a.product_id=p.id AND a.option_id=?)';$params[]=$option;}
        $facetWhere=$where;$facetParams=$params;
        $categoryClause=" AND EXISTS (SELECT 1 FROM catalog_product_categories pc JOIN catalog_categories c ON c.id=pc.category_id WHERE pc.product_id=p.id AND c.active=1 AND c.slug=?)";
        $brandClause=" AND EXISTS (SELECT 1 FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=p.id AND b.active=1 AND b.slug=?)";
        if($category!==''){$where.=$categoryClause;$params[]=$category;}
        if($brand!==''){$where.=$brandClause;$params[]=$brand;}
        $from=' FROM catalog_products p';
        $total=(int)$this->db->fetchOne('SELECT COUNT(*)'.$from.' WHERE '.$where,$params);
        $order='p.name,p.id';$orderParams=[];
        if($sort==='price_asc')$order='p.cents ASC,p.id';
        elseif($sort==='price_desc')$order='p.cents DESC,p.id';
        elseif($sort==='relevance'&&$rank){
            // FIELD returns zero for SQL-only matches. Put them after every ranked hit.
            $order='COALESCE(NULLIF(FIELD(p.id,'.implode(',',array_fill(0,count($rank),'?')).'),0),'.(count($rank)+1).'),p.name,p.id';
            $orderParams=$rank;
        }
        $items=$this->db->fetchAllAssociative(self::SELECT.' WHERE '.$where.' ORDER BY '.$order.' LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),array_merge($params,$orderParams));
        $categories=$this->db->fetchFirstColumn("SELECT slug FROM catalog_categories WHERE active=1 ORDER BY position,name");
        $categoryFacets=$this->db->fetchAllAssociative('SELECT c.slug,c.name,COUNT(DISTINCT p.id) AS count'.$from.' JOIN catalog_product_categories pc ON pc.product_id=p.id JOIN catalog_categories c ON c.id=pc.category_id AND c.active=1 WHERE '.$facetWhere.($brand!==''?$brandClause:'').' GROUP BY c.slug,c.name ORDER BY c.name',array_merge($facetParams,$brand!==''?[$brand]:[]));
        $brandFacets=$this->db->fetchAllAssociative('SELECT b.slug,b.name,COUNT(DISTINCT p.id) AS count'.$from.' JOIN catalog_product_brands pb ON pb.product_id=p.id JOIN catalog_brands b ON b.id=pb.brand_id AND b.active=1 WHERE '.$facetWhere.($category!==''?$categoryClause:'').' GROUP BY b.slug,b.name ORDER BY b.name',array_merge($facetParams,$category!==''?[$category]:[]));
        $optionFacets=$this->db->fetchAllAssociative('SELECT o.id,o.label,a.name,COUNT(DISTINCT p.id) AS count'.$from.' JOIN catalog_product_attribute_options pa ON pa.product_id=p.id JOIN catalog_attribute_options o ON o.id=pa.option_id JOIN catalog_attributes a ON a.id=pa.attribute_id WHERE '.$where.' GROUP BY o.id,o.label,a.name ORDER BY a.name,o.label LIMIT 200',$params);
        $batch=$this->batch->load(array_column($items,'id'),$now);
        $bundles=$this->bundles->publicDefinitions(array_column($items,'currency','id'));
        return new JsonResponse(['items'=>array_map(fn($r)=>$this->present($r,false,$now,$batch[$r['id']])+['bundle'=>$bundles[$r['id']]??null],$items),'total'=>$total,'page'=>$page,'limit'=>$limit,'categories'=>array_values(array_filter($categories,'is_string')),'facets'=>['categories'=>$categoryFacets,'brands'=>$brandFacets,'options'=>$optionFacets],'search_engine'=>$engine,'search_truncated'=>$truncated],200,['Cache-Control'=>'no-store']);
    }
    #[Route('/new-arrivals', methods:['GET'], priority:10)]
    public function newArrivals(): JsonResponse
    {
        $ids=$this->db->fetchFirstColumn("SELECT p.id FROM catalog_products p JOIN (SELECT aggregate_id,MIN(created_at) AS first_seen FROM catalog_outbox GROUP BY aggregate_id) o ON o.aggregate_id=p.id WHERE p.status='published' ORDER BY o.first_seen DESC,p.id LIMIT 10");
        return new JsonResponse(['items'=>$this->publicSummaries($ids,gmdate('Y-m-d H:i:s'))]);
    }

    #[Route('/batch', methods: ['GET'], priority: 10)]
    public function batch(Request $request): JsonResponse
    {
        $raw = $request->query->getString('ids');
        $ids = $raw === '' ? [] : explode(',', strtolower($raw));
        if (count($ids) > 50 || array_filter($ids, static fn(string $id): bool => !Uuid::isValid($id))) {
            throw new \InvalidArgumentException('Expected up to 50 valid product IDs.');
        }

        return new JsonResponse(['items' => $this->publicSummaries(array_values(array_unique($ids)), gmdate('Y-m-d H:i:s'), true)],200,['Cache-Control'=>'no-store']);
    }

    private function publicSummaries(array $ids, string $now, bool $includeSpecifications = false): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->fetchAllAssociative(self::SELECT." WHERE p.status='published' AND p.id IN ($placeholders)", $ids);
        $byId = array_column($rows, null, 'id');
        $batch = $this->batch->load(array_keys($byId), $now);
        $bundles = $this->bundles->publicDefinitions(array_column($rows,'currency','id'));
        $items = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $items[] = $this->present($byId[$id], false, $now, $batch[$id], $includeSpecifications)+['bundle'=>$bundles[$id]??null];
            }
        }

        return $items;
    }

    #[Route('/{id}', methods:['GET'])]
    public function detail(string $id): JsonResponse
    {
        if(!Uuid::isValid($id)) { return new JsonResponse(['error'=>'Product not found'],404); }
        $row=$this->db->fetchAssociative(self::SELECT." WHERE p.id=? AND p.status='published'",[$id]);
        if ($row === false) {
            return new JsonResponse(['error' => 'Product not found'], 404);
        }

        $now = gmdate('Y-m-d H:i:s');
        $product = $this->present($row, true, $now);
        $excluded = [$row['id'], ...array_column($product['content']['relations'], 'id')];
        $ids = $this->relatedProducts->findInSharedCategories($row['id'], $excluded);
        $product['suggestions'] = $this->publicSummaries($ids, $now);

        return new JsonResponse($product,200,['Cache-Control'=>'no-store']);
    }
    private function present(array $row,bool $detail,string $now,?array $batch=null, bool $includeSpecifications=false): array
    {
        $raw=$row['payload']===null?[]:json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        unset($row['payload']);
        $row['canonical_path']=\App\Catalog\Application\Content\ProductSeo::path($row['id'],$row['name']);
        if($detail)$row['canonical_url']=\App\Catalog\Application\Content\ProductSeo::origin().$row['canonical_path'];
        $fields=['category','brand','thumbnail','images','rating','discountPercentage','availabilityStatus','tags'];
        if($detail || $includeSpecifications) { $fields=array_merge($fields,['weight','dimensions','warrantyInformation','shippingInformation','returnPolicy','minimumOrderQuantity']); }
        foreach($fields as $key) { if(isset($raw[$key])) { $row[$key]=$raw[$key]; } }
        $row['categories']=$batch!==null?($batch['categories']??[]):$this->db->fetchAllAssociative('SELECT c.id,c.slug,c.name FROM catalog_product_categories pc JOIN catalog_categories c ON c.id=pc.category_id WHERE pc.product_id=? AND c.active=1 ORDER BY c.position,c.name',[$row['id']]);
        $brand=$batch!==null?($batch['brands'][0]??null):$this->db->fetchAssociative('SELECT b.id,b.slug,b.name FROM catalog_product_brands pb JOIN catalog_brands b ON b.id=pb.brand_id WHERE pb.product_id=? AND b.active=1',[$row['id']]);
        $row['category']=$row['categories'][0]['name']??null;
        $row['brand']=$brand['name']??null;
        $row['brand_details']=$brand?:null;
        $variant=$batch!==null?($batch['variants'][0]??null):$this->db->fetchAssociative('SELECT parent_id,image_url FROM catalog_variants WHERE product_id=?',[$row['id']]);
        if($variant){$row['parent_id']=$variant['parent_id'];if($variant['image_url']){$row['thumbnail']=$variant['image_url'];$row['images']=[$variant['image_url']];}}
        $content=$batch!==null?json_decode($batch['content'][0]['content']??'{}',true,512,JSON_THROW_ON_ERROR):($detail?$this->content->publicContent($row['id']):$this->content->content($row['id']));
        if(!empty($content['images'])){$row['images']=$content['images'];$row['thumbnail']=$content['images'][0];}
        $uploaded=$batch!==null?array_map(static fn($r)=>'/api/catalog/public/media/'.$r['id'],$batch['media']??[]):$this->media->urls($row['id']);
        if($uploaded){
            if($batch===null)$row['responsive_images']=$this->media->responsive($row['id']);
            else{
                $responsive=[];
                foreach($batch['responsive']??[] as $r){
                    $url='/api/catalog/public/media/'.$r['id'];
                    $responsive[$url]['alt_text']=$r['alt_text'];
                    $responsive[$url]['variants'][]=['url'=>$url.'?size='.$r['size_name'],'width'=>(int)$r['width'],'height'=>(int)$r['height']];
                }
                $row['responsive_images']=$responsive;
            }
        }
        if($batch!==null)$row['price_tiers']=array_map(static fn($r)=>['min_quantity'=>(int)$r['min_quantity'],'cents'=>(int)$r['cents']],$batch['tiers']??[]);
        if($uploaded){$row['images']=array_values(array_unique(array_merge($uploaded,$row['images']??[])));$row['thumbnail']=$uploaded[0];}
        if($detail) {
            $content['relations']=array_map(fn($p)=>$this->pricing->effective($p,$now),$content['relations']);
            $row['bundle']=$this->bundles->publicDefinition($row['id'],$row['currency']);
            $row['price_tiers']=$this->tiers->list($row['id']);
            $row['content']=$content;
            $row['attributes']=$this->variants->attributes($row['id']);
            $row['variants']=$this->variants->family($row['id'],true);
            $row['variants']['items']=array_map(fn($p)=>$this->pricing->effective($p,$now),$row['variants']['items']);
            $row['reviews']=array_map(static fn(array $review)=>array_intersect_key($review,array_flip(['rating','comment','date','reviewerName'])),array_filter($raw['reviews']??[],'is_array'));
            $row['meta']=array_intersect_key($raw['meta']??[],array_flip(['barcode','qrCode','createdAt','updatedAt']));
            $row['sourceStock']=$raw['stock']??null;
        }
        return $batch!==null?$this->pricing->applyPromotions($row,$batch['promotions']??[]):$this->pricing->effective($row,$now);
    }
}
