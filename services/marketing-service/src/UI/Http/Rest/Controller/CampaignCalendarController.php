<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class CampaignCalendarController
{
    public function __construct(private Connection $db) {}

    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/calendar',methods:['GET'])]
    public function month(Request $request):JsonResponse
    {
        $month=$request->query->get('month',gmdate('Y-m'));
        $headers=['Cache-Control'=>'private, no-store'];
        if (!is_string($month)||!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$month)) return new JsonResponse(['error'=>'Invalid month'],400,$headers);
        $start=new \DateTimeImmutable($month.'-01T00:00:00Z');
        $end=$start->modify('+1 month');
        $rows=$this->db->fetchAllAssociative("SELECT id,status,version,payload FROM marketing_records WHERE (JSON_EXTRACT(payload,'$.starts_at') IS NOT NULL OR JSON_EXTRACT(payload,'$.ends_at') IS NOT NULL) AND (JSON_EXTRACT(payload,'$.starts_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.starts_at')) < ?) AND (JSON_EXTRACT(payload,'$.ends_at') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(payload,'$.ends_at')) > ?) ORDER BY id LIMIT 501",[$end->format('Y-m-d\TH:i:s\Z'),$start->format('Y-m-d\TH:i:s\Z')]);
        $items=[];
        foreach(array_slice($rows,0,500) as $row){
            $data=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            $items[]=['id'=>$row['id'],'status'=>$row['status'],'name'=>$data['name'],'starts_at'=>$data['starts_at']??null,'ends_at'=>$data['ends_at']??null,'priority'=>$data['priority']??0];
        }
        return new JsonResponse(['month'=>$month,'items'=>$items,'truncated'=>count($rows)>500],200,$headers);
    }
}
