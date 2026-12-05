<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use App\Marketing\Domain\Campaign;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class PublicCampaignController
{
    public function __construct(private Connection $db) {}
    #[Route('/marketing/public/campaigns',methods:['GET'])]
    public function active(\Symfony\Component\HttpFoundation\Request $request): JsonResponse
    {
        $pricing=$request->query->get('mode')==='pricing';
        $filter=$pricing?" AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.automatic_discount'))='true'":"";
        $limit=$pricing?101:10;
        $rows=$this->db->fetchAllAssociative("SELECT id,version,payload FROM marketing_records WHERE status='active' AND (JSON_EXTRACT(payload,'$.starts_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.starts_at')) <= ?) AND (JSON_EXTRACT(payload,'$.ends_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.ends_at')) > ?) ".$filter." ORDER BY CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.priority')),'0') AS UNSIGNED) DESC, updated_at DESC,id LIMIT ".$limit,[$now=gmdate('Y-m-d\TH:i:s\Z'),$now]);
        if ($pricing&&count($rows)>100) return new JsonResponse(['error'=>'Too many active pricing campaigns'],503,['Cache-Control'=>'no-store']);
        $items=[];
        foreach ($rows as $row) {
            $data=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            if (!Campaign::visible($data,$now)) continue;
            if ($pricing) {
                $items[]=['id'=>$row['id'],'version'=>(int)$row['version'],'name'=>$data['name'],'discount_basis_points'=>$data['discount_basis_points'],'discount_kind'=>$data['discount_kind']??'percent','fixed_minor'=>$data['fixed_minor']??0,'maximum_discount_minor'=>$data['maximum_discount_minor']??0,'max_uses'=>$data['max_uses']??0,'per_customer'=>$data['per_customer']??0,'budget_minor'=>$data['budget_minor']??0,'currency'=>$data['currency']??null,'minimum_cents'=>$data['minimum_cents']??0,'product_ids'=>$data['product_ids']??[],'category_ids'=>$data['category_ids']??[],'brand_ids'=>$data['brand_ids']??[],'priority'=>$data['priority']??0,'customer_segment'=>$data['customer_segment']??'all','starts_at'=>$data['starts_at']??null,'ends_at'=>$data['ends_at']??null];
                continue;
            }
            $items[]=['id'=>$row['id'],'name'=>$data['name'],'description'=>$data['description']??'','image'=>$data['image']??'','mobile_image'=>$data['mobile_image']??'','translations'=>$data['translations']??[],'starts_at'=>$data['starts_at']??null,'ends_at'=>$data['ends_at']??null,'target'=>$data['target']??'/catalog'];
        }
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'no-store']);
    }
}
