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
    public function active(): JsonResponse
    {
        $rows=$this->db->fetchAllAssociative("SELECT id,payload FROM marketing_records WHERE status='active' AND (JSON_EXTRACT(payload,'$.starts_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.starts_at')) <= ?) AND (JSON_EXTRACT(payload,'$.ends_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.ends_at')) > ?) ORDER BY CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.priority')),'0') AS UNSIGNED) DESC, updated_at DESC,id LIMIT 10",[$now=gmdate('Y-m-d\TH:i:s\Z'),$now]);
        $items=[];
        foreach ($rows as $row) {
            $data=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            if (!Campaign::visible($data,$now)) continue;
            $items[]=['id'=>$row['id'],'name'=>$data['name'],'description'=>$data['description']??'','image'=>$data['image']??'','mobile_image'=>$data['mobile_image']??'','translations'=>$data['translations']??[],'starts_at'=>$data['starts_at']??null,'ends_at'=>$data['ends_at']??null,'target'=>$data['target']??'/catalog'];
        }
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'no-store']);
    }
}
