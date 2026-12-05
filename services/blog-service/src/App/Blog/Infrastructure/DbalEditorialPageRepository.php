<?php
declare(strict_types=1);

namespace App\Blog\Infrastructure;

use App\Blog\Domain\{EditorialPage, EditorialPageRepository, PageContent, PageEvent, PageEventType};
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class DbalEditorialPageRepository implements EditorialPageRepository
{
    public function __construct(private Connection $db) {}

    public function write(string $id, bool $create, callable $operation): array
    {
        return $this->db->transactional(function () use ($id, $create, $operation) {
            $page = new EditorialPage();
            if (!$create) {
                if (!$this->db->fetchOne('SELECT id FROM blog_pages WHERE id=? FOR UPDATE', [$id])) {
                    throw new NotFoundHttpException('Page introuvable.');
                }
                foreach ($this->db->iterateAssociative('SELECT * FROM blog_page_events WHERE page_id=? ORDER BY version', [$id]) as $row) {
                    $page->apply(self::event($row));
                }
            }

            return $operation($page);
        });
    }

    public function revision(string $id, int $version): PageEvent
    {
        $row = $this->db->fetchAssociative('SELECT * FROM blog_page_events WHERE page_id=? AND version=?', [$id, $version]);
        if (!$row) {
            throw new NotFoundHttpException('Révision introuvable.');
        }

        return self::event($row);
    }

    public function append(string $id, EditorialPage $page, PageEvent $event, bool $create): array
    {
        $projection = ($page->live ?? $event)->content->toArray() + [
            'published' => (int) ($page->live !== null),
            'archived' => (int) $page->archived,
            'version' => $event->version,
            'updated_at' => $event->recordedAt,
        ];
        $projection['seo_noindex'] = (int) $projection['seo_noindex'];
        if ($create) {
            $this->db->insert('blog_pages', ['id' => $id] + $projection);
        } else {
            $this->db->update('blog_pages', $projection, ['id' => $id]);
        }
        $this->db->insert('blog_page_events', [
            'page_id' => $id, 'version' => $event->version, 'type' => $event->type->value,
            'snapshot' => json_encode($event->content->toArray(), JSON_THROW_ON_ERROR),
            'actor' => $event->actor, 'recorded_at' => $event->recordedAt, 'restored_from' => $event->restoredFrom,
        ]);

        return ['id' => $id] + $event->content->toArray() + [
            'editorial_state' => $event->type->value,
            'published_version' => $page->live?->version,
            'slug_locked' => $page->publicSlug !== null,
            'published_slug' => $page->live?->content->slug->value,
            'has_draft' => $page->live?->version !== $event->version && !$page->archived,
        ] + $projection;
    }

    private static function event(array $row): PageEvent
    {
        return new PageEvent(
            (int) $row['version'], PageEventType::from($row['type']),
            PageContent::fromArray(json_decode($row['snapshot'], true, flags: JSON_THROW_ON_ERROR)),
            $row['actor'], $row['recorded_at'], $row['restored_from'] === null ? null : (int) $row['restored_from'],
        );
    }
}
