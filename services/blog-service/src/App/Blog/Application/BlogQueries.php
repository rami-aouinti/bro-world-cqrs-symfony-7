<?php
declare(strict_types=1);

namespace App\Blog\Application;

use Doctrine\DBAL\Connection;

final readonly class BlogQueries
{
    public function __construct(private Connection $db) {}

    public function publicPages(): array
    {
        return $this->db->fetchAllAssociative('SELECT slug,category,title,position FROM blog_pages WHERE published=1 ORDER BY category,position,title,id LIMIT 500');
    }

    public function publicPage(string $slug): ?array
    {
        return $this->db->fetchAssociative('SELECT slug,category,title,description,seo_title,seo_description,seo_noindex FROM blog_pages WHERE slug=? AND published=1', [$slug]) ?: null;
    }

    public function recordEditorialInteraction(string $slug, string $event): void
    {
        $column = match ($event) {
            'view' => 'views',
            'hotspot_click' => 'hotspot_clicks',
            default => throw new \InvalidArgumentException('Invalid editorial event.'),
        };
        $this->db->executeStatement(
            "INSERT INTO cms_editorial_metrics(page_id,day,$column) SELECT id,UTC_DATE(),1 FROM blog_pages WHERE slug=? AND published=1 ON DUPLICATE KEY UPDATE $column=cms_editorial_metrics.$column+1",
            [$slug],
        );
    }

    public function editorialMetrics(int $days): array
    {
        $start = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')))->modify('-'.($days-1).' days')->format('Y-m-d');
        return $this->db->fetchAllAssociative(
            'SELECT p.id,p.title,p.slug,SUM(m.views) AS views,SUM(m.hotspot_clicks) AS hotspot_clicks FROM cms_editorial_metrics m JOIN blog_pages p ON p.id=m.page_id WHERE m.day>=? GROUP BY p.id,p.title,p.slug ORDER BY views DESC,p.id LIMIT 100',
            [$start],
        );
    }

    public function editorialSeries(int $days): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $start = $today->modify('-'.($days-1).' days');
        $rows = $this->db->fetchAllAssociative('SELECT day,SUM(views) AS views,SUM(hotspot_clicks) AS hotspot_clicks FROM cms_editorial_metrics WHERE day BETWEEN ? AND ? GROUP BY day', [$start->format('Y-m-d'),$today->format('Y-m-d')]);
        $indexed = array_column($rows,null,'day');
        $series = [];
        for ($i=0;$i<$days;$i++) {
            $day = $start->modify("+$i days")->format('Y-m-d');
            $series[] = ['day'=>$day,'views'=>(int)($indexed[$day]['views']??0),'hotspot_clicks'=>(int)($indexed[$day]['hotspot_clicks']??0)];
        }
        return $series;
    }

    public function adminPages(int $page, string $search, string $status): array
    {
        $conditions = [];
        $parameters = [];
        if ($search !== '') {
            $conditions[] = "(JSON_UNQUOTE(JSON_EXTRACT(e.snapshot,'$.title')) LIKE ? ESCAPE '!' OR JSON_UNQUOTE(JSON_EXTRACT(e.snapshot,'$.slug')) LIKE ? ESCAPE '!')";
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $parameters = [$pattern, $pattern];
        }
        $filter = match ($status) {
            '' => null,
            'published' => 'p.published=1',
            'draft' => 'p.published=0 AND p.archived=0',
            'archived' => 'p.archived=1',
            'review' => "e.type='review_requested'",
            'approved' => "e.type='review_approved'",
            'rejected' => "e.type='review_rejected'",
            default => throw new \InvalidArgumentException('Statut inconnu.'),
        };
        if ($filter !== null) {
            $conditions[] = $filter;
        }
        $from = ' FROM blog_pages p INNER JOIN blog_page_events e ON e.page_id=p.id AND e.version=p.version'.
            ($conditions ? ' WHERE '.implode(' AND ', $conditions) : '');
        $limit = 50;
        $offset = ($page - 1) * $limit;
        $rows = $this->db->fetchAllAssociative(
            'SELECT p.id,p.version,p.updated_at,p.published,p.archived,p.slug AS public_slug,e.type,e.snapshot,EXISTS(SELECT 1 FROM blog_page_events v WHERE v.page_id=p.id AND v.type=\'published\') AS slug_locked'.
            $from.' ORDER BY p.updated_at DESC,p.id LIMIT '.$limit.' OFFSET '.$offset,
            $parameters,
        );

        return [
            'items' => array_map(static fn (array $row) => [
                'id' => $row['id'], 'version' => (int) $row['version'], 'updated_at' => $row['updated_at'],
                'published' => (int) $row['published'], 'archived' => (int) $row['archived'],
                'slug_locked' => (bool) $row['slug_locked'],
                'published_slug' => $row['published'] ? $row['public_slug'] : null,
                'editorial_state' => $row['type'],
                'has_draft' => !$row['archived'] && $row['type'] !== 'published',
            ] + json_decode($row['snapshot'], true, flags: JSON_THROW_ON_ERROR), $rows),
            'total' => (int) $this->db->fetchOne('SELECT COUNT(*)'.$from, $parameters), 'page' => $page, 'limit' => $limit,
        ];
    }

    public function revision(string $id, int $version): ?array
    {
        $row = $this->db->fetchAssociative('SELECT version,type,actor,recorded_at,restored_from,snapshot FROM blog_page_events WHERE page_id=? AND version=?', [$id, $version]);
        if (!$row) {
            return null;
        }
        $row['snapshot'] = json_decode($row['snapshot'], true, flags: JSON_THROW_ON_ERROR);
        return $row;
    }

    public function history(string $id, int $before): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT version,type,actor,recorded_at,restored_from FROM blog_page_events WHERE page_id=? AND version<? ORDER BY version DESC LIMIT 30',
            [$id, $before],
        );
    }
}
