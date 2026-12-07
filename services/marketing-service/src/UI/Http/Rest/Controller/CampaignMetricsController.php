<?php
declare(strict_types=1);
namespace UI\Http\Rest\Controller;
use App\Marketing\Domain\{Campaign,CampaignIntelligence,CampaignMetrics};
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class CampaignMetricsController
{
    public function __construct(private Connection $db) {}

    #[Route('/marketing/public/campaigns/{id}/events',methods:['POST'])]
    public function record(string $id,Request $request):JsonResponse
    {
        $headers=['Cache-Control'=>'no-store'];
        try{
            $id=Campaign::uuid($id);
            if(strlen($request->getContent())>256) return new JsonResponse(['error'=>'Invalid event'],400,$headers);
            $input=$request->toArray();
            if(count($input)!==1) return new JsonResponse(['error'=>'Invalid event'],400,$headers);
            $column=CampaignMetrics::event($input['type']??null);
            $row=$this->db->fetchAssociative("SELECT payload FROM marketing_records WHERE id=? AND status='active'",[$id]);
            if(!$row||!Campaign::visible(json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR),gmdate('Y-m-d\TH:i:s\Z'))) return new JsonResponse(null,204,$headers);
            $this->db->executeStatement("INSERT INTO campaign_daily_metrics(campaign_id,day,$column) VALUES(?,UTC_DATE(),1) ON DUPLICATE KEY UPDATE $column=$column+1",[$id]);
            return new JsonResponse(null,204,$headers);
        }catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return new JsonResponse(['error'=>'Invalid event'],400,$headers);}
    }

    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/campaigns/{id}/metrics',methods:['GET'])]
    public function metrics(string $id,Request $request):JsonResponse
    {
        $headers=['Cache-Control'=>'private, no-store'];
        try{$id=Campaign::uuid($id);$days=CampaignMetrics::period($request->query->get('days','30'));}
        catch(\InvalidArgumentException){return new JsonResponse(['error'=>'Invalid metrics request'],400,$headers);}
        $today=new \DateTimeImmutable('today',new \DateTimeZone('UTC'));
        $start=$today->modify('-'.($days-1).' days');
        $rows=$this->db->fetchAllAssociative('SELECT day,impressions,clicks FROM campaign_daily_metrics WHERE campaign_id=? AND day BETWEEN ? AND ? ORDER BY day',[$id,$start->format('Y-m-d'),$today->format('Y-m-d')]);
        $indexed=array_column($rows,null,'day');$series=[];$impressions=0;$clicks=0;
        for($i=0;$i<$days;$i++){
            $day=$start->modify("+$i days")->format('Y-m-d');$row=$indexed[$day]??[];
            $views=(int)($row['impressions']??0);$hits=(int)($row['clicks']??0);
            $series[]=['day'=>$day,'impressions'=>$views,'clicks'=>$hits];$impressions+=$views;$clicks+=$hits;
        }
        return new JsonResponse(['days'=>$days,'impressions'=>$impressions,'clicks'=>$clicks,'series'=>$series],200,$headers);
    }

    #[IsGranted('ROLE_PLATFORM_ADMIN')]
    #[Route('/marketing/admin/campaigns/{id}/intelligence', methods: ['GET'])]
    public function intelligence(string $id, Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            $id = Campaign::uuid($id);
            $days = CampaignMetrics::period($request->query->get('days', '30'));
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException) {
            return new JsonResponse(['error' => 'Invalid metrics request'], 400, $headers);
        }

        if (!$this->db->fetchOne('SELECT 1 FROM marketing_records WHERE id=?', [$id])) {
            return new JsonResponse(['error' => 'Campaign not found'], 404, $headers);
        }

        // Compare complete UTC days; exclude today's partial counters.
        $end = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $start = $end->modify('-' . $days . ' days');
        $previousStart = $start->modify('-' . $days . ' days');
        $aggregate = function (\DateTimeImmutable $from, \DateTimeImmutable $until) use ($id): array {
            $row = $this->db->fetchAssociative(
                'SELECT COALESCE(SUM(impressions),0) AS impressions, COALESCE(SUM(clicks),0) AS clicks FROM campaign_daily_metrics WHERE campaign_id=? AND day>=? AND day<?',
                [$id, $from->format('Y-m-d'), $until->format('Y-m-d')]
            );

            return [
                'from' => $from->format('Y-m-d'),
                'until_exclusive' => $until->format('Y-m-d'),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'clicks' => (int) ($row['clicks'] ?? 0),
            ];
        };
        $current = $aggregate($start, $end);
        $previous = $aggregate($previousStart, $start);

        return new JsonResponse([
            'days' => $days,
            'current' => $current,
            'previous' => $previous,
            'intelligence' => CampaignIntelligence::analyse(
                $current['impressions'], $current['clicks'],
                $previous['impressions'], $previous['clicks']
            ),
            'measurement' => 'aggregate_public_events',
            'conversion_attribution_available' => false,
        ], 200, $headers);
    }
}
