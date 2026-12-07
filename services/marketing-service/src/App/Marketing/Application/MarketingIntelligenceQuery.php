<?php

declare(strict_types=1);

namespace App\Marketing\Application;

use App\Marketing\Domain\CampaignIntelligence;
use App\Marketing\Domain\CampaignMetrics;
use App\Marketing\Domain\CampaignStatus;
use Doctrine\DBAL\Connection;

final readonly class MarketingIntelligenceQuery
{
    private const PAGE_SIZE = 25;

    public function __construct(private Connection $db)
    {
    }

    public function overview(int $days, int $page, string $sort, ?string $status): array
    {
        $days = CampaignMetrics::period($days);
        if ($page < 1 || $page > 10000) {
            throw new \InvalidArgumentException('Invalid page');
        }
        if ($status !== null && CampaignStatus::tryFrom($status) === null) {
            throw new \InvalidArgumentException('Invalid campaign status');
        }
        $order = match ($sort) {
            'clicks' => 'clicks DESC',
            'impressions' => 'impressions DESC',
            'ctr' => 'CASE WHEN impressions >= 100 AND clicks <= impressions THEN clicks / NULLIF(impressions, 0) ELSE NULL END DESC',
            default => throw new \InvalidArgumentException('Invalid ranking'),
        };

        $end = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $start = $end->modify('-' . $days . ' days');
        $previousStart = $start->modify('-' . $days . ' days');
        $boundary = $start->format('Y-m-d');
        $params = [$boundary, $boundary, $boundary, $boundary, $previousStart->format('Y-m-d'), $end->format('Y-m-d')];
        $where = $status === null ? '' : ' WHERE r.status = ?';
        if ($status !== null) {
            $params[] = $status;
        }

        $source = ' FROM marketing_records r LEFT JOIN (
            SELECT campaign_id,
                SUM(CASE WHEN day >= ? THEN impressions ELSE 0 END) AS impressions,
                SUM(CASE WHEN day >= ? THEN clicks ELSE 0 END) AS clicks,
                SUM(CASE WHEN day < ? THEN impressions ELSE 0 END) AS previous_impressions,
                SUM(CASE WHEN day < ? THEN clicks ELSE 0 END) AS previous_clicks
            FROM campaign_daily_metrics WHERE day >= ? AND day < ?
            GROUP BY campaign_id
        ) m ON m.campaign_id = r.id' . $where;

        $summary = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS total,
                COALESCE(SUM(m.impressions), 0) AS impressions,
                COALESCE(SUM(m.clicks), 0) AS clicks,
                COALESCE(SUM(m.previous_impressions), 0) AS previous_impressions,
                COALESCE(SUM(m.previous_clicks), 0) AS previous_clicks,
                COALESCE(SUM(CASE WHEN m.clicks > m.impressions OR m.previous_clicks > m.previous_impressions THEN 1 ELSE 0 END), 0) AS tracking_review_count'
            . $source,
            $params
        );
        $rows = $this->db->fetchAllAssociative(
            "SELECT r.id, r.status, JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')) AS name,
                COALESCE(m.impressions, 0) AS impressions,
                COALESCE(m.clicks, 0) AS clicks,
                COALESCE(m.previous_impressions, 0) AS previous_impressions,
                COALESCE(m.previous_clicks, 0) AS previous_clicks"
            . $source . ' ORDER BY ' . $order . ', r.id ASC LIMIT ' . self::PAGE_SIZE
            . ' OFFSET ' . (($page - 1) * self::PAGE_SIZE),
            $params
        );

        $items = [];
        foreach ($rows as $row) {
            $counts = self::counts($row);
            $items[] = ['id' => $row['id'], 'name' => $row['name'], 'status' => $row['status']]
                + $counts + ['intelligence' => self::analyse($counts)];
        }
        $counts = self::counts($summary ?: []);

        return [
            'days' => $days,
            'from' => $boundary,
            'until_exclusive' => $end->format('Y-m-d'),
            'previous_from' => $previousStart->format('Y-m-d'),
            'page' => $page,
            'limit' => self::PAGE_SIZE,
            'total' => (int) ($summary['total'] ?? 0),
            'sort' => $sort,
            'status' => $status,
            'summary' => $counts + [
                'intelligence' => self::analyse($counts),
                'tracking_review_count' => (int) ($summary['tracking_review_count'] ?? 0),
            ],
            'items' => $items,
            'measurement' => 'aggregate_public_events',
            'conversion_attribution_available' => false,
        ];
    }

    private static function counts(array $row): array
    {
        return [
            'impressions' => (int) ($row['impressions'] ?? 0),
            'clicks' => (int) ($row['clicks'] ?? 0),
            'previous_impressions' => (int) ($row['previous_impressions'] ?? 0),
            'previous_clicks' => (int) ($row['previous_clicks'] ?? 0),
        ];
    }

    private static function analyse(array $counts): array
    {
        return CampaignIntelligence::analyse(
            $counts['impressions'],
            $counts['clicks'],
            $counts['previous_impressions'],
            $counts['previous_clicks']
        );
    }
}
