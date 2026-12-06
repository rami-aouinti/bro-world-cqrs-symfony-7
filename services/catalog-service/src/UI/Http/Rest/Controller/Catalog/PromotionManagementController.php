<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;

use App\Catalog\Application\Pricing\ManagePricing;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class PromotionManagementController
{
    public function __construct(private Connection $db,private ManagePricing $pricing,private Security $security){}
    #[Route('/catalog/pricing/promotions',methods:['GET'])]
    public function list(Request $r):JsonResponse
    {
        $page=max(1,min(1000,$r->query->getInt('page',1)));
        $limit=max(1,min(100,$r->query->getInt('limit',25)));
        $status=$r->query->getString('status','');$q=mb_substr(trim($r->query->getString('q')),0,100);
        $now=gmdate('Y-m-d H:i:s');$conditions=[];$params=[];
        switch($status){
            case 'active':$conditions[]='r.active=1 AND r.starts_at<=? AND r.ends_at>?';array_push($params,$now,$now);break;
            case 'scheduled':$conditions[]='r.active=1 AND r.starts_at>?';$params[]=$now;break;
            case 'expired':$conditions[]='r.active=1 AND r.ends_at<=?';$params[]=$now;break;
            case 'disabled':$conditions[]='r.active=0';break;
            case '':break;
            default:return new JsonResponse(['error'=>'Invalid status'],400);
        }
        foreach(['category'=>'catalog_product_categories','brand'=>'catalog_product_brands'] as $key=>$table){
            $id=$r->query->getString($key,'');if($id==='')continue;
            if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid taxonomy'],400);
            $conditions[]="EXISTS (SELECT 1 FROM $table t WHERE t.product_id=r.product_id AND t.".$key."_id=?)";$params[]=$id;
        }
        if($q!==''){$conditions[]="(r.name LIKE ? ESCAPE '!' OR p.name LIKE ? ESCAPE '!' OR p.sku LIKE ? ESCAPE '!')";$pattern='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';array_push($params,$pattern,$pattern,$pattern);}
        $month=$r->query->getString('month','');
        if($month!==''){
            if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month))return new JsonResponse(['error'=>'Invalid month'],400);
            $first=new \DateTimeImmutable($month.'-01',new \DateTimeZone('UTC'));
            $conditions[]='r.starts_at<? AND r.ends_at>?';array_push($params,$first->modify('+1 month')->format('Y-m-d H:i:s'),$first->format('Y-m-d H:i:s'));
        }
        $from=' FROM catalog_promotions r JOIN catalog_products p ON p.id=r.product_id'.($conditions?' WHERE '.implode(' AND ',$conditions):'');
        $total=(int)$this->db->fetchOne('SELECT COUNT(*)'.$from,$params);
        $items=$this->db->fetchAllAssociative('SELECT r.*,p.name AS product_name,p.sku,p.cents AS base_cents,p.status AS product_status'.$from.' ORDER BY r.starts_at DESC,r.id LIMIT '.$limit.' OFFSET '.(($page-1)*$limit),$params);
        return new JsonResponse(['items'=>$items,'total'=>$total,'page'=>$page,'limit'=>$limit],200,['Cache-Control'=>'private,no-store']);
    }
    #[Route('/catalog/pricing/promotions/references',methods:['GET'])]
    public function references(Request $r):JsonResponse
    {
        $ids=array_values(array_unique(explode(',',$r->query->getString('ids',''))));
        if(count($ids)>100||array_filter($ids,static fn(string $id):bool=>!Uuid::isValid($id)))return new JsonResponse(['error'=>'Invalid promotion references'],400);
        $items=$this->db->fetchAllAssociative('SELECT id,name FROM catalog_promotions WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids);
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'private,no-store']);
    }
    #[Route('/catalog/pricing/promotions/bulk',methods:['PATCH'])]
    public function bulk(Request $r):JsonResponse
    {
        $body=$r->toArray();$ids=$body['ids']??null;$patch=$body['patch']??null;
        if(!is_array($ids)||!array_is_list($ids)||count($ids)<1||count($ids)>50||!is_array($patch)||!$patch||array_diff(array_keys($patch),['active','name','kind','amount','starts_at','ends_at']))return new JsonResponse(['error'=>'Invalid bulk request'],400);
        foreach($ids as $id)if(!is_string($id)||!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid promotion ID'],400);
        $actor=$this->security->getUser();$hash=$actor?hash('sha256',$actor->getUserIdentifier()):null;$items=[];
        foreach(array_unique($ids) as $id){
            try{
                $this->db->transactional(function()use($id,$patch,$hash):void{
                    $product=$this->db->fetchOne('SELECT product_id FROM catalog_promotions WHERE id=?',[$id]);
                    if(!$product)throw new \InvalidArgumentException('Promotion not found');
                    $this->db->fetchOne('SELECT id FROM catalog_products WHERE id=? FOR UPDATE',[$product]);
                    $row=$this->db->fetchAssociative('SELECT * FROM catalog_promotions WHERE id=? FOR UPDATE',[$id]);
                    if(!$row)throw new \InvalidArgumentException('Promotion not found');
                    $current=['name'=>$row['name'],'kind'=>$row['kind'],'amount'=>(int)$row['amount'],'active'=>(bool)$row['active'],'starts_at'=>str_replace(' ','T',$row['starts_at']).'Z','ends_at'=>str_replace(' ','T',$row['ends_at']).'Z'];
                    $this->pricing->save($product,$id,array_replace($current,$patch),$hash);
                });
                $items[]=['id'=>$id,'ok'=>true];
            }catch(\InvalidArgumentException $e){$items[]=['id'=>$id,'ok'=>false,'error'=>$e->getMessage()];}
            catch(\Throwable){$items[]=['id'=>$id,'ok'=>false,'error'=>'Promotion update failed'];}
        }
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'private,no-store']);
    }
}
