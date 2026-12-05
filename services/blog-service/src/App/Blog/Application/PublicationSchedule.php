<?php
declare(strict_types=1);
namespace App\Blog\Application;
use App\Blog\Domain\PageEventType;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class PublicationSchedule
{
    public function __construct(private Connection $db, private ChangePageHandler $change) {}

    public function get(string $id): ?array
    {
        return $this->db->fetchAssociative('SELECT version,publish_at,actor,status FROM cms_publication_schedule WHERE page_id=?', [$id]) ?: null;
    }

    public function schedule(string $id, int $version, string $when, string $actor): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,3})?(?:Z|[+-]\d{2}:\d{2})$/D', $when)) {
            throw new \InvalidArgumentException('Use an ISO timestamp with timezone.');
        }
        try {
            $date = new \DateTimeImmutable($when);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($errors && ($errors['warning_count'] || $errors['error_count'])) {
                throw new \InvalidArgumentException('Invalid publication date.');
            }
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Invalid publication date.', previous: $e);
        }
        if ($date <= new \DateTimeImmutable()) {
            throw new \InvalidArgumentException('Publication date must be in the future.');
        }
        $utc = $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        return $this->db->transactional(function () use ($id,$version,$utc,$actor) {
            $page = $this->lockPage($id);
            if ((int)$page['version'] !== $version || $page['archived']) {
                throw new \DomainException('Page changed or archived.');
            }
            $event = $this->db->fetchAssociative('SELECT type,snapshot FROM blog_page_events WHERE page_id=? AND version=?', [$id,$version]);
            $type = $event['type'] ?? null;
            if (!in_array($type, ['draft_saved','draft_restored','review_approved','unpublished'], true)) {
                throw new \DomainException('Save a publishable draft or approve the review first.');
            }
            $snapshot = json_decode($event['snapshot'], true, flags: JSON_THROW_ON_ERROR);
            if (trim($snapshot['description'] ?? '') === '') {
                throw new \InvalidArgumentException('Add content before scheduling.');
            }
            $this->db->executeStatement("INSERT INTO cms_publication_schedule(page_id,version,publish_at,actor,status) VALUES(?,?,?,?,'pending') ON DUPLICATE KEY UPDATE version=VALUES(version),publish_at=VALUES(publish_at),actor=VALUES(actor),status='pending'", [$id,$version,$utc,$actor]);
            return $this->get($id);
        });
    }

    public function cancel(string $id, int $version): void
    {
        $this->db->transactional(function () use ($id,$version) {
            $page = $this->lockPage($id);
            if ((int)$page['version'] !== $version) {
                throw new \DomainException('Page changed.');
            }
            $this->db->executeStatement("UPDATE cms_publication_schedule SET status='cancelled' WHERE page_id=? AND status='pending'", [$id]);
        });
    }

    public function publishDue(): array
    {
        $ids = $this->db->fetchFirstColumn("SELECT page_id FROM cms_publication_schedule WHERE status='pending' AND publish_at<=UTC_TIMESTAMP() ORDER BY publish_at LIMIT 100");
        $result = ['published'=>0,'stale'=>0,'failed'=>0];
        foreach ($ids as $id) {
            try {
                $status = $this->db->transactional(function () use ($id) {
                    $page = $this->lockPage($id);
                    $job = $this->db->fetchAssociative("SELECT * FROM cms_publication_schedule WHERE page_id=? AND status='pending' AND publish_at<=UTC_TIMESTAMP() FOR UPDATE", [$id]);
                    if (!$job) return 'skipped';
                    if ((int)$page['version'] !== (int)$job['version'] || $page['archived']) {
                        $this->db->update('cms_publication_schedule',['status'=>'stale'],['page_id'=>$id]);
                        return 'stale';
                    }
                    ($this->change)(new ChangePage($id,(int)$job['version'],PageEventType::Published,$job['actor']));
                    $this->db->update('cms_publication_schedule',['status'=>'published'],['page_id'=>$id]);
                    return 'published';
                });
                if (isset($result[$status])) ++$result[$status];
            } catch (\Throwable $e) {
                ++$result['failed'];
                error_log('CMS scheduled publication failed for '.$id.': '.$e->getMessage());
            }
        }
        return $result;
    }

    private function lockPage(string $id): array
    {
        return $this->db->fetchAssociative('SELECT version,archived FROM blog_pages WHERE id=? FOR UPDATE', [$id]) ?: throw new NotFoundHttpException('Page not found.');
    }
}
