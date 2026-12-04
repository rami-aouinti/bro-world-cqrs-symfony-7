<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final readonly class PublicCampaignController
{
    public function __construct(private Connection $db) {}
    #[Route('/marketing/public/campaigns',methods:['GET'])]
    public function active(): JsonResponse
    {
        $rows=$this->db->fetchAllAssociative("SELECT id,payload FROM marketing_records WHERE status='active' ORDER BY updated_at DESC,id LIMIT 10");
        $items=[];
        foreach ($rows as $row) {
            $data=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            $items[]=['id'=>$row['id'],'name'=>$data['name'],'description'=>$data['description']??'','image'=>$data['image']??'','target'=>$data['target']??'/catalog'];
        }
        return new JsonResponse(['items'=>$items],200,['Cache-Control'=>'no-store']);
    }
}
