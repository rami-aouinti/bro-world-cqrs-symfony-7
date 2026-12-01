<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use App\Catalog\Application\Content\ProductSeo;
use App\Catalog\Infrastructure\ReadModel\ElasticProductIndex;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
final readonly class SuggestionController {
 public function __construct(private Connection $db,private ElasticProductIndex $index,private \App\Catalog\Infrastructure\ReadModel\SearchCandidateCache $searchCache){}
 #[Route('/catalog/public/suggestions',methods:['GET'])]
 public function suggest(Request $r):JsonResponse{
  $q=mb_substr(trim($r->query->getString('q')),0,80);
  if(mb_strlen($q)<2)return new JsonResponse(['items'=>[],'search_engine'=>'none']);
  $ids=[];$engine='mysql';
  try{$ids=array_values(array_unique(array_filter($this->searchCache->remember('suggest',$q,fn()=>$this->index->suggest($q)),static fn($id)=>is_string($id)&&Uuid::isValid($id))));$engine='hybrid';}catch(\Exception){}
  $rows=[];
  if($ids){
   $placeholders=implode(',',array_fill(0,count($ids),'?'));
   $rows=$this->db->fetchAllAssociative("SELECT id,name,sku FROM catalog_products WHERE status='published' AND id IN (".$placeholders.") ORDER BY FIELD(id,".$placeholders.")",array_merge($ids,$ids));
  }
  $literal=strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']);
  if(count($rows)<8){
   $extra=$this->db->fetchAllAssociative("SELECT id,name,sku FROM catalog_products WHERE status='published' AND (name LIKE ? ESCAPE '!' OR sku LIKE ? ESCAPE '!') ORDER BY name,id LIMIT 16",[$literal.'%',$literal.'%']);
   $seen=array_column($rows,'id');foreach($extra as $p){if(in_array($p['id'],$seen,true))continue;$rows[]=$p;$seen[]=$p['id'];if(count($rows)>=8)break;}
  }
  return new JsonResponse(['items'=>array_map(static fn($p)=>$p+['canonical_path'=>ProductSeo::path($p['id'],$p['name'])],$rows),'search_engine'=>$engine]);
 }
}
