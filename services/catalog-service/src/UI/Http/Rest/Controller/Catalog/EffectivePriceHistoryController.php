<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller\Catalog;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class EffectivePriceHistoryController
{
    public function __construct(private Connection $db){}
    #[Route('/catalog/pricing/{id}/effective-history',methods:['GET'])]
    public function list(string $id,Request $request):JsonResponse
    {
        $headers=['Cache-Control'=>'private, no-store'];
        if(!Uuid::isValid($id))return new JsonResponse(['error'=>'Invalid product ID'],400,$headers);
        if(!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))return new JsonResponse(['error'=>'Product not found'],404,$headers);
        $limit=max(1,min(100,$request->query->getInt('limit',50)));
        $before=$request->query->getString('before','');
        if($before!==''&&!preg_match('/^[1-9][0-9]{0,18}$/D',$before))return new JsonResponse(['error'=>'Invalid cursor'],400,$headers);
        $items=$this->db->fetchAllAssociative('SELECT id,base_cents,effective_cents,currency,promotion_id,observed_at FROM catalog_effective_price_observations WHERE product_id=?'.($before===''?'':' AND id<?').' ORDER BY id DESC LIMIT '.($limit+1),$before===''?[$id]:[$id,$before]);
        $more=count($items)>$limit;$items=array_slice($items,0,$limit);
        foreach($items as &$row){$row['id']=(string)$row['id'];$row['base_cents']=(int)$row['base_cents'];$row['effective_cents']=(int)$row['effective_cents'];}unset($row);
        return new JsonResponse(['items'=>$items,'next_cursor'=>$more?$items[count($items)-1]['id']:null,'history_type'=>'observed'],200,$headers);
    }
}
